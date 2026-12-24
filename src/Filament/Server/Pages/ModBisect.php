<?php

namespace Xolli\ModBisect\Filament\Server\Pages;

use App\Enums\SubuserPermission;
use App\Models\Server;
use App\Repositories\Daemon\DaemonFileRepository;
use App\Traits\Filament\BlockAccessInConflict;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Throwable;
use Xolli\ModBisect\Support\Permissions;
use Xolli\ModBisect\Models\BisectRun;
use Xolli\ModBisect\Services\RunEngine;
use Xolli\ModBisect\Support\Bisector;

class ModBisect extends Page
{
    use BlockAccessInConflict {
        canAccess as canAccessWhenNotInConflict;
    }

    public const PLUGIN_ID = 'mod-bisect';

    protected static string|\BackedEnum|null $navigationIcon = 'tabler-bug-off';

    protected static ?string $slug = 'mod-bisect';

    protected static ?int $navigationSort = 32;

    protected string $view = 'mod-bisect::page';

    public string $preset = 'minecraft-mods';

    public string $folder = 'mods';

    public string $pattern = '*.jar';

    public string $mode = 'auto';

    public string $errorLines = '';

    public int $stableSeconds = 30;

    public int $startTimeout = 300;

    public int $repeats = 1;

    public bool $aliveOk = false;

    public bool $backup = false;

    public bool $dependencies = true;

    /** @var list<string> */
    public array $pinned = [];

    public string $search = '';

    public bool $showSetup = false;

    public static function canAccess(): bool
    {
        $server = Filament::getTenant();

        return static::canAccessWhenNotInConflict()
            && $server instanceof Server
            && user() !== null
            && Permissions::canView(user(), $server);
    }

    public static function getNavigationLabel(): string
    {
        return trans('mod-bisect::strings.navigation');
    }

    public function getTitle(): string
    {
        return trans('mod-bisect::strings.title');
    }

    public function mount(): void
    {
        $defaults = config('mod-bisect.defaults');
        $this->stableSeconds = (int) $defaults['stable_seconds'];
        $this->startTimeout = (int) $defaults['start_timeout'];
        $this->repeats = (int) $defaults['repeats'];

        $this->applyPreset($this->detectPreset());
    }

    // ------------------------------------------------------------------ actions

    public function updatedPreset(string $preset): void
    {
        $this->applyPreset($preset);
    }

    public function scan(): void
    {
        $this->authorizeManage();

        $folder = trim(str_replace('\\', '/', $this->folder), '/ ');

        if ($folder === '' || str_contains('/' . $folder . '/', '/../') || str_starts_with($folder, config('mod-bisect.quarantine'))) {
            $this->addError('folder', trans('mod-bisect::strings.setup.folder_invalid'));

            return;
        }

        if ($this->run()?->isOpen()) {
            return;
        }

        $preset = config('mod-bisect.presets.' . $this->preset) ?? config('mod-bisect.presets.custom');

        app(RunEngine::class)->scan($this->getServer(), user(), [
            'preset' => $this->preset,
            'folder' => $folder,
            'pattern' => trim($this->pattern) ?: '*',
            'inspect' => $preset['inspect'],
            'mode' => $this->mode === 'manual' ? 'manual' : 'auto',
            'errors' => array_values(array_filter(array_map('trim', preg_split('/\R/', $this->errorLines)))),
            'stable_seconds' => max(5, min(3600, $this->stableSeconds)),
            'start_timeout' => max(30, min(7200, $this->startTimeout)),
            'repeats' => max(1, min(5, $this->repeats)),
            'alive_ok' => $this->aliveOk,
            'backup' => $this->backup && user()?->can(SubuserPermission::BackupCreate, $this->getServer()),
            'dependencies' => $this->dependencies,
        ]);

        $this->showSetup = false;
        $this->pinned = [];
    }

    public function start(): void
    {
        $this->authorizeManage();

        $run = $this->run();

        if ($run?->status !== 'ready') {
            return;
        }

        $keys = array_column($run->units, 'key');
        $pinned = array_values(array_intersect($this->pinned, $keys));

        if (count($pinned) >= count($keys)) {
            Notification::make()->title(trans('mod-bisect::strings.ready.all_pinned'))->danger()->send();

            return;
        }

        app(RunEngine::class)->start($run, $pinned);
    }

    public function answer(bool $problem): void
    {
        $this->authorizeManage();

        $run = $this->run();

        if ($run?->status === 'waiting') {
            app(RunEngine::class)->answer($run, $problem);
        }
    }

    public function abort(): void
    {
        $this->authorizeManage();

        $run = $this->run();

        if ($run?->isOpen()) {
            app(RunEngine::class)->abort($run);
        }
    }

    public function disableCulprits(): void
    {
        $this->authorizeManage();
        abort_unless($this->canDisable(), 403);

        $run = $this->run();

        if ($run === null) {
            return;
        }

        try {
            $folder = app(RunEngine::class)->disableCulprits($run);

            Notification::make()
                ->title(trans('mod-bisect::strings.result.disabled_title'))
                ->body(trans('mod-bisect::strings.result.disabled_body', ['folder' => $folder]))
                ->success()
                ->send();
        } catch (Throwable $exception) {
            report($exception);

            Notification::make()->title(trans('mod-bisect::strings.result.disable_failed'))->danger()->send();
        }
    }

    public function newHunt(): void
    {
        $this->showSetup = true;
    }

    // ------------------------------------------------------------------ data for the view

    public function run(): ?BisectRun
    {
        return BisectRun::query()
            ->where('server_id', $this->getServer()->id)
            ->latest('id')
            ->first();
    }

    /**
     * @return \Illuminate\Support\Collection<int, BisectRun>
     */
    public function history()
    {
        return BisectRun::query()
            ->where('server_id', $this->getServer()->id)
            ->whereIn('status', ['finished', 'aborted', 'failed'])
            ->whereNotNull('started_at')
            ->latest('id')
            ->limit(8)
            ->get();
    }

    public function canManage(): bool
    {
        $server = $this->getServer();
        $user = user();

        return $user !== null && Permissions::canRun($user, $server);
    }

    public function canDisable(): bool
    {
        return user() !== null && Permissions::canDisable(user(), $this->getServer());
    }

    public function canBackup(): bool
    {
        return (bool) user()?->can(SubuserPermission::BackupCreate, $this->getServer());
    }

    /**
     * @return array<string, string>
     */
    public function presets(): array
    {
        $presets = [];

        foreach (array_keys(config('mod-bisect.presets')) as $key) {
            $presets[$key] = trans('mod-bisect::strings.presets.' . $key);
        }

        return $presets;
    }

    /**
     * @return array{done: int, left: int, candidates: int, percent: int}
     */
    public function progress(BisectRun $run): array
    {
        $done = count($run->tests);
        $suspects = count(array_filter($run->units, fn (array $unit) => !($unit['pinned'] ?? false)));
        $candidates = $done < 2 ? $suspects : (int) ($run->current['candidates'] ?? $suspects);
        $left = $run->status === 'restoring' ? 0 : max(1, Bisector::estimateRemaining($candidates) + max(0, 2 - $done));
        $left = min($left, 99);

        return [
            'done' => $done,
            'left' => $left,
            'candidates' => $candidates,
            'percent' => $run->status === 'restoring' ? 100 : (int) round(100 * $done / max(1, $done + $left)),
        ];
    }

    /**
     * Tests needed for a hunt on $count mods: two checks first, then about log2(n).
     */
    public function estimate(int $count): int
    {
        return 2 + Bisector::estimateRemaining($count);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function visibleUnits(BisectRun $run): array
    {
        $search = mb_strtolower(trim($this->search));

        return array_values(array_filter($run->units, fn (array $unit) => $search === ''
            || str_contains(mb_strtolower($unit['key']), $search)
            || str_contains(mb_strtolower((string) $unit['name']), $search)));
    }

    public function excerpt(BisectRun $run): array
    {
        // The console of the smallest failing test is the closest to the culprit alone.
        // Tests where an error line was seen come first: their console shows the error.
        $failing = collect($run->tests)->where('problem', true)
            ->sortBy(fn ($test) => [$test['line'] ? 0 : 1, count($test['enabled'])]);

        foreach ($failing as $test) {
            if (($test['excerpt'] ?? []) !== [] || $test['line']) {
                return $test;
            }
        }

        return [];
    }

    // ------------------------------------------------------------------ helpers

    protected function getServer(): Server
    {
        $server = Filament::getTenant();

        abort_unless($server instanceof Server, 404);

        return $server;
    }

    private function authorizeManage(): void
    {
        abort_unless($this->canManage(), 403);
    }

    private function applyPreset(string $preset): void
    {
        $config = config('mod-bisect.presets.' . $preset);

        if ($config === null) {
            return;
        }

        $this->preset = $preset;

        if ($preset !== 'custom') {
            $this->folder = $config['folder'];
            $this->pattern = $config['pattern'];
        }

        $this->errorLines = implode("\n", $config['errors']);
    }

    /**
     * Guesses the game from the folders of the server.
     */
    private function detectPreset(): string
    {
        try {
            $files = app(DaemonFileRepository::class)->setServer($this->getServer());
            $root = collect($files->getDirectory('/'))->where('directory', true)->pluck('name')->all();
        } catch (Throwable) {
            return 'minecraft-mods';
        }

        $has = fn (string $name) => in_array($name, $root, true);

        return match (true) {
            $has('BepInEx') => 'bepinex',
            $has('oxide') => 'oxide',
            $has('carbon') => 'carbon',
            $has('mods') => 'minecraft-mods',
            $has('plugins') => 'minecraft-plugins',
            default => 'minecraft-mods',
        };
    }
}
