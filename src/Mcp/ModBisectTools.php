<?php

namespace Xolli\ModBisect\Mcp;

use App\Enums\SubuserPermission;
use App\Models\Server;
use Xolli\ModBisect\Models\BisectRun;
use Xolli\ModBisect\Services\RunEngine;
use Xolli\ModBisect\Support\Permissions;
use Xolli\PelicanMcp\Mcp\ToolContext;
use Xolli\PelicanMcp\Mcp\ToolException;
use Xolli\PelicanMcp\Mcp\Tools\ToolGroup;

/** Mod Bisect tools for the Pelican MCP plugin, added through its documented extension point. */
final class ModBisectTools extends ToolGroup
{
    public function tools(): array
    {
        $server = ['server' => self::serverProp()];

        return [
            $this->tool('bisect_status', 'Mod hunt status', 'State of the latest mod hunt on a server: status, progress, the culprits found, the question waiting for an answer, and the last log lines.',
                'files:read', $server, ['server'], fn (array $a, ToolContext $ctx) => $this->status($a, $ctx), ['readOnly' => true]),

            $this->tool('bisect_scan', 'Prepare a mod hunt', 'Scan the mods folder to prepare a hunt for the mod that crashes or breaks the server. Call bisect_status until the status is "ready", then bisect_start.',
                'files:write', $server + [
                    'preset' => self::str('Game type.', ['enum' => array_keys((array) config('mod-bisect.presets'))]),
                    'folder' => self::str('Mods folder, if not the preset\'s one.'),
                    'mode' => self::str('"auto": the console decides if a test is good. "manual": answer each test with bisect_answer.', ['enum' => ['auto', 'manual']]),
                    'errors' => self::strings('Console lines that mean the problem is there (auto mode). The preset already knows the usual crashes.'),
                    'backup' => self::bool('Make a backup first (default false).'),
                ], ['server', 'preset'], fn (array $a, ToolContext $ctx) => $this->scan($a, $ctx)),

            $this->tool('bisect_start', 'Start the mod hunt', 'Start a prepared hunt. The server restarts several times with part of its mods turned off, then every mod is put back. Confirm with the user first.',
                'files:write', $server + [
                    'pinned' => self::strings('Mods that are certainly fine and stay on (keys from bisect_status).'),
                ], ['server'], fn (array $a, ToolContext $ctx) => $this->start($a, $ctx), ['destructive' => true]),

            $this->tool('bisect_answer', 'Answer a test', 'In manual mode, say whether the problem happened in the current test.',
                'files:write', $server + ['problem' => self::bool('true when the problem is there, false when everything works.')],
                ['server', 'problem'], fn (array $a, ToolContext $ctx) => $this->answer($a, $ctx)),

            $this->tool('bisect_stop', 'Stop the mod hunt', 'Stop the running hunt and put every mod back.',
                'files:write', $server, ['server'], fn (array $a, ToolContext $ctx) => $this->stop($a, $ctx), ['destructive' => true]),
        ];
    }

    private function status(array $a, ToolContext $ctx): array
    {
        [$server] = $this->open($a, $ctx, false);
        $run = $this->latest($server);
        if (!$run) {
            return ['status' => 'none', 'message' => 'No hunt yet on this server. Use bisect_scan.'];
        }

        return [
            'status' => $run->status,
            'phase' => $run->phase,
            'mode' => $run->settings['mode'] ?? 'auto',
            'outcome' => $run->outcome,
            'culprits' => $run->culprits,
            'tests_done' => count($run->tests),
            'mods' => count($run->units),
            'units' => $run->status === 'ready' ? array_map(fn ($u) => ['key' => $u['key'], 'name' => $u['name'] ?? null], array_slice($run->units, 0, 200)) : null,
            'waiting_for_answer' => $run->status === 'waiting',
            'error' => $run->error,
            'log' => array_map(fn ($l) => ['event' => $l['key'] ?? null] + (array) ($l['params'] ?? []), array_slice($run->log, -10)),
        ];
    }

    private function scan(array $a, ToolContext $ctx): array
    {
        [$server] = $this->open($a, $ctx, true);
        if ($this->latest($server)?->isOpen()) {
            throw new ToolException('A hunt is already open on this server. Use bisect_status, or bisect_stop first.');
        }

        $presetKey = (string) ($a['preset'] ?? 'custom');
        $preset = config("mod-bisect.presets.$presetKey") ?? throw new ToolException('Unknown preset.');
        $folder = trim(str_replace('\\', '/', (string) ($a['folder'] ?? '') ?: (string) $preset['folder']), '/ ');
        if ($folder === '' || str_contains('/' . $folder . '/', '/../') || str_starts_with($folder, (string) config('mod-bisect.quarantine'))) {
            throw new ToolException('Give a valid mods folder inside the server.');
        }

        $defaults = config('mod-bisect.defaults');
        $run = app(RunEngine::class)->scan($server, $ctx->user, [
            'preset' => $presetKey,
            'folder' => $folder,
            'pattern' => $preset['pattern'] ?? '*',
            'inspect' => $preset['inspect'] ?? null,
            'mode' => ($a['mode'] ?? 'auto') === 'manual' ? 'manual' : 'auto',
            'errors' => array_values(array_filter(array_map('trim', self::stringList($a['errors'] ?? [], 'errors')))),
            'stable_seconds' => (int) $defaults['stable_seconds'],
            'start_timeout' => (int) $defaults['start_timeout'],
            'repeats' => (int) $defaults['repeats'],
            'alive_ok' => false,
            'backup' => ($a['backup'] ?? false) === true && $ctx->user->can(SubuserPermission::BackupCreate, $server),
            'dependencies' => true,
        ]);

        return ['status' => $run->status, 'message' => 'Scanning. Call bisect_status until it is "ready".'];
    }

    private function start(array $a, ToolContext $ctx): array
    {
        [$server] = $this->open($a, $ctx, true);
        $run = $this->latest($server);
        if ($run?->status !== 'ready') {
            throw new ToolException('No hunt is ready. Use bisect_scan, then wait for "ready".');
        }

        $keys = array_column($run->units, 'key');
        $pinned = array_values(array_intersect(self::stringList($a['pinned'] ?? [], 'pinned'), $keys));
        if (count($pinned) >= count($keys)) {
            throw new ToolException('Leave at least one mod unpinned.');
        }

        app(RunEngine::class)->start($run, $pinned);

        return ['status' => $run->fresh()->status, 'pinned' => count($pinned)];
    }

    private function answer(array $a, ToolContext $ctx): array
    {
        [$server] = $this->open($a, $ctx, true);
        $run = $this->latest($server);
        if ($run?->status !== 'waiting') {
            throw new ToolException('No test is waiting for an answer.');
        }

        app(RunEngine::class)->answer($run, ($a['problem'] ?? false) === true);

        return ['status' => $run->fresh()->status];
    }

    private function stop(array $a, ToolContext $ctx): array
    {
        [$server] = $this->open($a, $ctx, true);
        $run = $this->latest($server);
        if (!$run?->isOpen()) {
            throw new ToolException('No hunt is running.');
        }

        app(RunEngine::class)->abort($run);

        return ['status' => $run->fresh()->status];
    }

    /** @return array{0: Server} */
    private function open(array $a, ToolContext $ctx, bool $run): array
    {
        $server = $ctx->server($a['server'] ?? '', SubuserPermission::FileRead, false);

        if (!Permissions::canView($ctx->user, $server)) {
            throw new ToolException('Your panel account may not use Mod Bisect on this server (missing "mod-bisect.view").');
        }
        if ($run && !Permissions::canRun($ctx->user, $server)) {
            throw new ToolException('Your panel account may only follow hunts here: running one needs "mod-bisect.run", file update and create, and start and stop.');
        }

        return [$server];
    }

    private function latest(Server $server): ?BisectRun
    {
        return BisectRun::query()->where('server_id', $server->id)->latest('id')->first();
    }
}
