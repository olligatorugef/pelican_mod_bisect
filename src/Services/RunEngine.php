<?php

namespace Xolli\ModBisect\Services;

use App\Enums\ContainerStatus;
use App\Exceptions\Repository\FileNotFoundException;
use App\Facades\Activity;
use App\Models\Backup;
use App\Models\Server;
use App\Models\User;
use App\Repositories\Daemon\DaemonFileRepository;
use App\Repositories\Daemon\DaemonServerRepository;
use App\Services\Backups\InitiateBackupService;
use Filament\Notifications\Notification;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Str;
use Throwable;
use Xolli\ModBisect\Jobs\TickRun;
use Xolli\ModBisect\Models\BisectRun;
use Xolli\ModBisect\Support\Bisector;
use Xolli\ModBisect\Support\ModInspector;

/**
 * Moves a hunt forward, one small step per call. Each step reads the state of the server and
 * does at most one thing (send a power action, move files, record a result), so a hunt survives
 * a restart of the queue worker, of Wings or of the panel.
 */
class RunEngine
{
    private const MAX_ERRORS = 8;

    // ------------------------------------------------------------------ starting a hunt

    /**
     * @param  array<string, mixed>  $settings
     */
    public function scan(Server $server, User $user, array $settings): BisectRun
    {
        $run = BisectRun::create([
            'server_id' => $server->id,
            'user_id' => $user->id,
            'status' => 'scanning',
            'phase' => 'leftovers',
            'settings' => $settings,
        ]);

        $run->addLog('scan_started', ['folder' => $settings['folder']]);
        $run->save();

        $this->kick($run);

        return $run;
    }

    /**
     * @param  list<string>  $pinned
     */
    public function start(BisectRun $run, array $pinned): void
    {
        abort_unless($run->status === 'ready', 409);

        $pinned = array_flip($pinned);
        $run->units = array_map(function (array $unit) use ($pinned) {
            $unit['pinned'] = isset($pinned[$unit['key']]);

            return $unit;
        }, $run->units);

        $run->status = 'running';
        $run->phase = ($run->settings['backup'] ?? false) ? 'backup' : 'next';
        $run->current = [];
        $run->started_at = now();
        $run->addLog('started', ['mods' => count($run->units), 'pinned' => count($pinned)]);
        $run->save();

        $this->activity($run, 'start', ['mods' => count($run->units), 'folder' => $run->settings['folder']]);
        $this->kick($run);
    }

    /**
     * The user tried the server and says whether the problem is still there.
     */
    public function answer(BisectRun $run, bool $problem): void
    {
        abort_unless($run->status === 'waiting' && $run->phase === 'asking', 409);

        $this->record($run, $problem, 'user');
        $run->status = 'running';
        $run->save();

        $this->kick($run);
    }

    public function abort(BisectRun $run): void
    {
        abort_unless($run->isOpen(), 409);

        $run->addLog('aborted');

        if ($run->status === 'scanning' || $run->status === 'ready') {
            $this->finish($run, 'aborted', false);

            return;
        }

        $this->activity($run, 'abort');
        $this->beginRestore($run, 'aborted');
    }

    /**
     * Turns the culprits off for good: they go to "<folder>-disabled" next to the mod folder.
     */
    public function disableCulprits(BisectRun $run): string
    {
        abort_unless($run->status === 'finished' && $run->outcome === 'found' && !($run->current['culprits_disabled'] ?? false), 409);

        $folder = $run->settings['folder'];
        $target = $folder . '-disabled';

        $this->ensureFolder($run->server, $target);
        $this->files($run->server)->renameFiles('/', array_map(fn (string $key) => [
            'from' => $folder . '/' . $key,
            'to' => $target . '/' . $key,
        ], $run->culprits ?? []));

        $current = $run->current;
        $current['culprits_disabled'] = true;
        $run->current = $current;
        $run->addLog('culprits_disabled', ['folder' => $target]);
        $run->save();

        $this->activity($run, 'disable', ['mods' => implode(', ', array_map($run->label(...), $run->culprits ?? [])), 'folder' => $target]);

        return $target;
    }

    public function kick(BisectRun $run): void
    {
        $run->tick_token = Str::random(32);
        $run->ticked_at = now();
        $run->save();

        TickRun::dispatch($run->id, $run->tick_token)->delay(now()->addSeconds(1));
    }

    // ------------------------------------------------------------------ the steps

    /**
     * One step. Returns whether the hunt needs another one.
     */
    public function tick(BisectRun $run): bool
    {
        if (!$run->isActive()) {
            return false;
        }

        try {
            $user = $run->user;

            if ($user) {
                auth()->setUser($user);
            }

            if ($run->status !== 'restoring' && $run->server->isInConflictState()) {
                $this->fail($run, 'conflict');

                return $run->isActive();
            }

            match ($run->status) {
                'scanning' => $this->stepScan($run),
                'running' => $this->stepRun($run),
                'restoring' => $this->stepRestore($run),
            };

            $this->clearErrors($run);
        } catch (Throwable $exception) {
            $this->countError($run, $exception);
        } finally {
            auth()->forgetUser();
        }

        $run->ticked_at = now();
        $run->save();

        return $run->isActive();
    }

    private function stepScan(BisectRun $run): void
    {
        match ($run->phase) {
            'leftovers' => $this->restoreLeftovers($run),
            'listing' => $this->listUnits($run),
            'inspecting' => $this->inspectUnits($run),
        };
    }

    private function stepRun(BisectRun $run): void
    {
        match ($run->phase) {
            'backup' => $this->stepBackup($run),
            'next' => $this->stepNext($run),
            'stopping' => $this->stopped($run) && $this->setPhase($run, 'applying'),
            'applying' => $this->stepApply($run),
            'watching' => $this->stepWatch($run),
        };
    }

    private function stepRestore(BisectRun $run): void
    {
        if ($run->phase === 'stopping') {
            if ($run->disabled === [] && !($run->current['server_started'] ?? false)) {
                $this->finish($run, $run->current['final'] ?? 'finished', false);

                return;
            }

            if ($this->stopped($run)) {
                $this->setPhase($run, 'files');
            }

            return;
        }

        $this->apply($run, array_column($run->units, 'key'));
        $run->addLog('restored', ['mods' => count($run->units)]);
        $this->finish($run, $run->current['final'] ?? 'finished', (bool) ($run->current['server_started'] ?? false));
    }

    // ------------------------------------------------------------------ scanning

    /**
     * Mods left in the quarantine folder by a hunt that never finished go back first.
     */
    private function restoreLeftovers(BisectRun $run): void
    {
        $folder = $run->settings['folder'];
        $quarantine = $this->quarantine($folder);

        $entries = $this->listDirectory($run->server, $quarantine) ?? [];
        $inFolder = $this->listDirectory($run->server, $folder);

        if ($inFolder === null) {
            $this->fail($run, 'no_folder');

            return;
        }

        $present = array_flip(array_column($inFolder, 'name'));

        $moves = [];

        foreach ($entries as $entry) {
            if (!isset($present[$entry['name']])) {
                $moves[] = ['from' => $quarantine . '/' . $entry['name'], 'to' => $folder . '/' . $entry['name']];
            }
        }

        foreach (array_chunk($moves, 200) as $chunk) {
            $this->files($run->server)->renameFiles('/', $chunk);
        }

        if ($moves !== []) {
            $run->addLog('leftovers_restored', ['mods' => count($moves)]);
        }

        $this->setPhase($run, 'listing');
    }

    private function listUnits(BisectRun $run): void
    {
        $settings = $run->settings;
        $patterns = array_filter(array_map('trim', explode(',', (string) ($settings['pattern'] ?: '*'))));
        $units = [];

        foreach ($this->listDirectory($run->server, $settings['folder']) ?? [] as $entry) {
            $name = (string) $entry['name'];
            $isDirectory = (bool) ($entry['directory'] ?? false);

            if (str_starts_with($name, '.') || ($entry['symlink'] ?? false)) {
                continue;
            }

            $matches = false;

            foreach ($patterns as $pattern) {
                // A "*" pattern takes folders too (BepInEx packages); "*.jar" only takes files.
                if (fnmatch($pattern, $name, FNM_CASEFOLD) && (!$isDirectory || $pattern === '*')) {
                    $matches = true;
                }
            }

            if ($matches) {
                $units[] = [
                    'key' => $name,
                    'directory' => $isDirectory,
                    'size' => (int) ($entry['size'] ?? 0),
                    'name' => null,
                    'version' => null,
                    'loader' => null,
                    'ids' => [],
                    'requires' => [],
                    'needs' => [],
                    'pinned' => false,
                    'inspected' => false,
                ];
            }
        }

        usort($units, fn (array $a, array $b) => strnatcasecmp($a['key'], $b['key']));

        if ($units === []) {
            $this->fail($run, 'no_mods');

            return;
        }

        if (count($units) > 2000) {
            $this->fail($run, 'too_many');

            return;
        }

        $run->units = $units;
        $run->addLog('listed', ['mods' => count($units)]);
        $this->setPhase($run, 'inspecting');
    }

    private function inspectUnits(BisectRun $run): void
    {
        $settings = $run->settings;
        $inspect = $settings['inspect'] ?? null;
        $units = $run->units;
        $budget = (int) config('mod-bisect.inspect_per_tick', 12);
        $deadline = microtime(true) + 20;

        foreach ($units as $index => $unit) {
            if ($unit['inspected']) {
                continue;
            }

            if ($budget-- <= 0 || microtime(true) > $deadline) {
                break;
            }

            $info = null;
            $path = $settings['folder'] . '/' . $unit['key'];

            try {
                if ($inspect === 'jar' && !$unit['directory'] && str_ends_with(strtolower($unit['key']), '.jar')
                    && $unit['size'] <= (int) config('mod-bisect.max_inspect_bytes')) {
                    $info = ModInspector::fromJar($this->files($run->server)->getContent($path, (int) config('mod-bisect.max_inspect_bytes')));
                } elseif ($inspect === 'thunderstore' && $unit['directory']) {
                    $info = ModInspector::fromThunderstoreManifest($unit['key'], $this->files($run->server)->getContent($path . '/manifest.json', 1048576));
                }
            } catch (Throwable) {
                $info = null;
            }

            $units[$index] = array_merge($unit, $info ?? [], ['inspected' => true]);
        }

        $run->units = $units;

        if (collect($units)->contains('inspected', false)) {
            return;
        }

        $run->units = $this->resolveNeeds($units);
        $run->status = 'ready';
        $run->phase = null;
        $run->addLog('scanned', [
            'mods' => count($units),
            'named' => collect($units)->filter(fn ($unit) => $unit['name'] !== null)->count(),
            'links' => collect($run->units)->sum(fn ($unit) => count($unit['needs'])),
        ]);
    }

    /**
     * Turns the ids a mod requires into the files of the folder that provide them.
     *
     * @param  list<array<string, mixed>>  $units
     * @return list<array<string, mixed>>
     */
    private function resolveNeeds(array $units): array
    {
        $byId = [];

        foreach ($units as $unit) {
            foreach ($unit['ids'] as $id) {
                $byId[strtolower($id)] ??= $unit['key'];
            }
        }

        foreach ($units as $index => $unit) {
            $needs = [];

            foreach ($unit['requires'] as $id) {
                $key = $byId[strtolower($id)] ?? null;

                if ($key !== null && $key !== $unit['key']) {
                    $needs[] = $key;
                }
            }

            $units[$index]['needs'] = array_values(array_unique($needs));
        }

        return $units;
    }

    // ------------------------------------------------------------------ running tests

    private function stepBackup(BisectRun $run): void
    {
        $current = $run->current ?? [];

        if (!isset($current['backup'])) {
            $backup = app(InitiateBackupService::class)->handle($run->server, 'Mod Bisect ' . now()->format('Y-m-d H:i'));
            $current['backup'] = $backup->id;
            $current['backup_at'] = now()->timestamp;
            $run->current = $current;
            $run->addLog('backup_started');

            return;
        }

        $backup = Backup::query()->find($current['backup']);

        if ($backup === null || ($backup->completed_at !== null && !$backup->is_successful)) {
            $this->fail($run, 'backup_failed');

            return;
        }

        if ($backup->completed_at !== null) {
            $run->addLog('backup_done');
            $run->current = [];
            $this->setPhase($run, 'next');
        } elseif (now()->timestamp - $current['backup_at'] > 6 * 3600) {
            $this->fail($run, 'backup_failed');
        }
    }

    private function stepNext(BisectRun $run): void
    {
        $next = $this->bisector($run)->next();

        if ($next['type'] !== 'test') {
            $run->outcome = $next['type'] === 'done' ? 'found' : $next['type'];
            $run->culprits = $next['culprits'] ?? null;
            $run->addLog('outcome_' . $run->outcome, [
                'mods' => implode(', ', array_map($run->label(...), $run->culprits ?? [])),
                'tests' => count($run->tests),
            ]);
            $this->beginRestore($run, 'finished');

            return;
        }

        $run->current = [
            'enabled' => $next['enabled'],
            'key' => $next['key'],
            'candidates' => $next['candidates'],
            'attempt' => 1,
            'number' => count($run->tests) + 1,
            'server_started' => $run->current['server_started'] ?? false,
        ];

        $run->addLog('test_started', [
            'number' => count($run->tests) + 1,
            'on' => count($next['enabled']),
            'total' => count($run->units),
        ]);

        $this->setPhase($run, 'stopping');
    }

    private function stepApply(BisectRun $run): void
    {
        $this->apply($run, $run->current['enabled']);

        $this->daemon($run->server)->power('start');

        $current = $run->current;
        $current['started_at'] = now()->timestamp;
        $current['server_started'] = true;
        unset($current['stop_sent'], $current['kill_sent'], $current['ready_at'], $current['alive'], $current['uptime'], $current['snapshot'], $current['state'], $current['lines']);
        $run->current = $current;

        if (($run->settings['mode'] ?? 'auto') === 'manual') {
            $run->status = 'waiting';
            $this->setPhase($run, 'asking');

            return;
        }

        $this->setPhase($run, 'watching');
    }

    private function stepWatch(BisectRun $run): void
    {
        $settings = $run->settings;
        $current = $run->current;
        $now = now()->timestamp;
        $elapsed = $now - $current['started_at'];

        $details = $this->daemon($run->server)->getDetailsIfAnswered(4);
        $lines = $this->consoleLines($run->server);

        // The console starting over means the server crashed and Wings started it again.
        if ($lines !== [] && count($lines) < ($current['lines'] ?? 0)) {
            $run->current = $current;
            $this->record($run, true, 'restarted');

            return;
        }

        if ($lines !== []) {
            $current['snapshot'] = array_slice($lines, -40);
            $current['lines'] = count($lines);
        }

        $run->current = $current;

        foreach ($lines as $line) {
            if ($this->matchesError($line, $settings['errors'] ?? [])) {
                $this->record($run, true, 'error_line', $line);

                return;
            }
        }

        if ($details === null) {
            // Wings does not answer: wait, the timeout below still applies.
            $current['state'] = null;
        } else {
            $state = ContainerStatus::tryFrom($details['state'] ?? '');
            $uptime = $details['utilization']['uptime'] ?? null;
            $alive = in_array($state, [ContainerStatus::Starting, ContainerStatus::Running], true);
            $current['state'] = $state?->value;

            if ($alive) {
                // Uptime going back to zero: it crashed and Wings started it again.
                if (is_numeric($uptime) && isset($current['uptime']) && $uptime + 1000 < $current['uptime']) {
                    $run->current = $current;
                    $this->record($run, true, 'restarted');

                    return;
                }

                $current['alive'] = true;
                $current['uptime'] = is_numeric($uptime) ? (int) $uptime : null;
            } elseif (($current['alive'] ?? false) || $elapsed > 45) {
                $run->current = $current;
                $this->record($run, true, 'crash');

                return;
            }

            if ($state === ContainerStatus::Running) {
                $current['ready_at'] ??= $now;

                if ($now - $current['ready_at'] >= (int) $settings['stable_seconds']) {
                    $run->current = $current;
                    $this->record($run, false, 'stable');

                    return;
                }
            }
        }

        $run->current = $current;

        if (!isset($current['ready_at']) && $elapsed > (int) $settings['start_timeout']) {
            if (($settings['alive_ok'] ?? false) && ($current['alive'] ?? false)) {
                $this->record($run, false, 'alive');
            } else {
                $this->record($run, true, 'timeout');
            }
        }
    }

    /**
     * Saves the result of the test that just ran, or runs it again when the settings ask for it.
     */
    private function record(BisectRun $run, bool $problem, string $reason, ?string $line = null): void
    {
        $current = $run->current;
        $settings = $run->settings;

        if (!$problem && $current['attempt'] < max(1, (int) ($settings['repeats'] ?? 1))) {
            $current['attempt']++;
            $run->current = $current;
            $run->addLog('repeat', ['attempt' => $current['attempt']]);
            $this->setPhase($run, 'stopping');

            return;
        }

        $results = $run->results;
        $results[$current['key']] = $problem;
        $run->results = $results;

        $tests = $run->tests;
        $tests[] = [
            'number' => count($tests) + 1,
            'enabled' => $current['enabled'],
            'problem' => $problem,
            'reason' => $reason,
            'line' => $line !== null ? mb_substr($line, 0, 500) : null,
            'seconds' => isset($current['started_at']) ? now()->timestamp - $current['started_at'] : null,
            'excerpt' => $problem ? array_slice($current['snapshot'] ?? [], -30) : [],
            'at' => now()->timestamp,
        ];
        $run->tests = $tests;

        $run->addLog($problem ? 'test_problem' : 'test_ok', [
            'number' => count($tests),
            'on' => count($current['enabled']),
            'reason' => $reason,
        ]);

        $this->setPhase($run, 'next');
    }

    // ------------------------------------------------------------------ the end

    private function beginRestore(BisectRun $run, string $final): void
    {
        $current = $run->current ?? [];
        $current['final'] = $final;
        unset($current['stop_sent'], $current['kill_sent']);
        $run->current = $current;
        $run->status = 'restoring';
        $run->phase = 'stopping';
        $run->save();

        $this->kick($run);
    }

    private function finish(BisectRun $run, string $status, bool $stoppedServer): void
    {
        $run->status = $status;
        $run->phase = null;
        $run->finished_at = now();
        $run->tick_token = null;
        $run->save();

        if ($status === 'finished') {
            $this->activity($run, 'finish', [
                'outcome' => $run->outcome,
                'mods' => implode(', ', array_map($run->label(...), $run->culprits ?? [])),
                'tests' => count($run->tests),
            ]);
        }

        if (in_array($status, ['finished', 'failed'], true) && $run->started_at !== null) {
            $this->notify($run, $stoppedServer);
        }

        $this->prune($run->server_id);
    }

    private function fail(BisectRun $run, string $error): void
    {
        $run->error = $error;
        $run->addLog('error_' . $error);

        if (in_array($run->status, ['running', 'waiting'], true)) {
            $this->beginRestore($run, 'failed');

            return;
        }

        $this->finish($run, 'failed', false);
    }

    private function countError(BisectRun $run, Throwable $exception): void
    {
        report($exception);

        $current = $run->current ?? [];
        $current['errors'] = ($current['errors'] ?? 0) + 1;
        $current['last_error'] = mb_substr($exception->getMessage(), 0, 300);
        $run->current = $current;

        if ($current['errors'] < self::MAX_ERRORS) {
            return;
        }

        $run->error = 'daemon';
        $run->addLog('error_daemon', ['message' => $current['last_error']]);

        if ($run->status === 'restoring' || $run->status === 'scanning') {
            // Files still in the quarantine folder go back at the next scan.
            $this->finish($run, 'failed', false);
        } else {
            $this->beginRestore($run, 'failed');
        }
    }

    private function clearErrors(BisectRun $run): void
    {
        if (isset($run->current['errors'])) {
            $current = $run->current;
            unset($current['errors'], $current['last_error']);
            $run->current = $current;
        }
    }

    private function notify(BisectRun $run, bool $stoppedServer): void
    {
        $user = $run->user;

        if (!$user) {
            return;
        }

        $locale = app()->getLocale();
        app()->setLocale($user->language ?: config('app.locale', 'en'));

        try {
            $body = match (true) {
                $run->status === 'failed' => trans('mod-bisect::strings.notify.failed', ['error' => trans('mod-bisect::strings.errors.' . $run->error)]),
                $run->outcome === 'found' => trans_choice('mod-bisect::strings.notify.found', count($run->culprits ?? []), [
                    'mods' => implode(', ', array_map($run->label(...), $run->culprits ?? [])),
                ]),
                default => trans('mod-bisect::strings.outcome.' . $run->outcome . '.title'),
            };

            Notification::make()
                ->title(trans('mod-bisect::strings.notify.title', ['server' => $run->server->name]))
                ->body($body . ($stoppedServer ? ' ' . trans('mod-bisect::strings.notify.stopped') : ''))
                ->status($run->outcome === 'found' ? 'success' : 'warning')
                ->sendToDatabase($user);
        } catch (Throwable $exception) {
            report($exception);
        } finally {
            app()->setLocale($locale);
        }
    }

    private function prune(int $serverId): void
    {
        $keep = BisectRun::query()->where('server_id', $serverId)->latest('id')->limit((int) config('mod-bisect.keep_runs', 10))->pluck('id');

        BisectRun::query()
            ->where('server_id', $serverId)
            ->whereNotIn('id', $keep)
            ->whereNotIn('status', BisectRun::OPEN)
            ->delete();
    }

    // ------------------------------------------------------------------ server and files

    /**
     * Stops the server, and kills it when it takes too long. True once it is stopped.
     */
    private function stopped(BisectRun $run): bool
    {
        $state = $this->daemon($run->server)->getState(4);
        $current = $run->current ?? [];
        $now = now()->timestamp;
        $current['state'] = $state?->value;
        $run->current = $current;

        if ($state === null) {
            return false;
        }

        if ($state === ContainerStatus::Missing) {
            throw new \RuntimeException('The server is not on its node.');
        }

        if (in_array($state, [ContainerStatus::Offline, ContainerStatus::Exited, ContainerStatus::Dead, ContainerStatus::Created], true)) {
            return true;
        }

        if (!isset($current['stop_sent'])) {
            $this->daemon($run->server)->power('stop');
            $current['stop_sent'] = $now;
        } elseif (!isset($current['kill_sent']) && $now - $current['stop_sent'] > (int) config('mod-bisect.stop_timeout', 90)) {
            $this->daemon($run->server)->power('kill');
            $current['kill_sent'] = $now;
        }

        $run->current = $current;

        return false;
    }

    /**
     * Puts the mods of $enabled in the mod folder and every other one in the quarantine folder.
     *
     * @param  list<string>  $enabled
     */
    private function apply(BisectRun $run, array $enabled): void
    {
        $folder = $run->settings['folder'];
        $quarantine = $this->quarantine($folder);
        $on = array_flip($enabled);
        $disabled = array_flip($run->disabled);
        $moves = [];

        foreach ($run->units as $unit) {
            $key = $unit['key'];

            if (!isset($on[$key]) && !isset($disabled[$key])) {
                $moves[] = ['from' => $folder . '/' . $key, 'to' => $quarantine . '/' . $key, 'key' => $key, 'off' => true];
            } elseif (isset($on[$key]) && isset($disabled[$key])) {
                $moves[] = ['from' => $quarantine . '/' . $key, 'to' => $folder . '/' . $key, 'key' => $key, 'off' => false];
            }
        }

        if ($moves === []) {
            return;
        }

        $this->ensureFolder($run->server, $quarantine);

        foreach (array_chunk($moves, 200) as $chunk) {
            try {
                $this->files($run->server)->renameFiles('/', array_map(fn ($move) => ['from' => $move['from'], 'to' => $move['to']], $chunk));
            } catch (Throwable $exception) {
                // Some files may have moved: read what is really where before trying again.
                $this->reconcile($run);

                throw $exception;
            }

            foreach ($chunk as $move) {
                if ($move['off']) {
                    $disabled[$move['key']] = true;
                } else {
                    unset($disabled[$move['key']]);
                }
            }

            $run->disabled = array_keys($disabled);
            $run->save();
        }
    }

    private function reconcile(BisectRun $run): void
    {
        try {
            $inQuarantine = array_column($this->listDirectory($run->server, $this->quarantine($run->settings['folder'])) ?? [], 'name');
        } catch (Throwable) {
            return;
        }

        $known = array_flip(array_column($run->units, 'key'));
        $run->disabled = array_values(array_filter($inQuarantine, fn ($name) => isset($known[$name])));
        $run->save();
    }

    private function ensureFolder(Server $server, string $path): void
    {
        $built = '';

        foreach (explode('/', trim($path, '/')) as $segment) {
            try {
                $this->files($server)->createDirectory($segment, $built === '' ? '/' : $built);
            } catch (Throwable) {
                // Already there.
            }

            $built .= '/' . $segment;
        }
    }

    /**
     * Entries of a folder of the server, or null when the folder does not exist.
     *
     * @return list<array<string, mixed>>|null
     */
    private function listDirectory(Server $server, string $path): ?array
    {
        try {
            return array_values($this->files($server)->getDirectory($path));
        } catch (FileNotFoundException) {
            return null;
        } catch (RequestException $exception) {
            if ($exception->response->notFound()) {
                return null;
            }

            throw $exception;
        }
    }

    private function quarantine(string $folder): string
    {
        return config('mod-bisect.quarantine', '.mod-bisect') . '/' . $folder;
    }

    /**
     * @return list<string>
     */
    private function consoleLines(Server $server): array
    {
        try {
            $response = $this->daemon($server)->getHttpClient()->timeout(5)->get("/api/servers/{$server->uuid}/logs", ['size' => 200]);
        } catch (Throwable) {
            return [];
        }

        $lines = $response->successful() ? ($response->json('data') ?? []) : [];

        return array_values(array_map(fn ($line) => self::plain((string) $line), is_array($lines) ? $lines : []));
    }

    public static function plain(string $line): string
    {
        return rtrim(preg_replace('/\x1b\[[0-9;?]*[A-Za-z]|\x1b\][^\x07]*\x07|[\x00-\x08\x0b-\x1f]/', '', $line) ?? $line);
    }

    /**
     * @param  list<string>  $errors
     */
    public static function matchesError(string $line, array $errors): bool
    {
        foreach ($errors as $error) {
            $error = trim((string) $error);

            if ($error === '') {
                continue;
            }

            if (preg_match('#^/.+/[a-z]*$#i', $error)) {
                if (@preg_match($error, $line) === 1) {
                    return true;
                }
            } elseif (stripos($line, $error) !== false) {
                return true;
            }
        }

        return false;
    }

    // ------------------------------------------------------------------ helpers

    public function bisector(BisectRun $run): Bisector
    {
        $useNeeds = $run->settings['dependencies'] ?? true;
        $suspects = [];
        $pinned = [];
        $requires = [];

        foreach ($run->units as $unit) {
            if ($unit['pinned'] ?? false) {
                $pinned[] = $unit['key'];
            } else {
                $suspects[] = $unit['key'];
            }

            if ($useNeeds && $unit['needs'] !== []) {
                $requires[$unit['key']] = $unit['needs'];
            }
        }

        return new Bisector($suspects, $pinned, $requires, $run->results);
    }

    private function setPhase(BisectRun $run, string $phase): bool
    {
        $current = $run->current ?? [];
        $current['phase_at'] = now()->timestamp;
        $run->current = $current;
        $run->phase = $phase;

        return true;
    }

    private function activity(BisectRun $run, string $event, array $properties = []): void
    {
        try {
            $log = Activity::event('server:mod-bisect.' . $event)->subject($run->server)->property($properties);

            if ($run->user) {
                $log->actor($run->user);
            }

            $log->log();
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function files(Server $server): DaemonFileRepository
    {
        return app(DaemonFileRepository::class)->setServer($server);
    }

    private function daemon(Server $server): DaemonServerRepository
    {
        return app(DaemonServerRepository::class)->setServer($server);
    }
}
