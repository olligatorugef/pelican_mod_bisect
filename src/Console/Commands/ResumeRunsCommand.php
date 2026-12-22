<?php

namespace Xolli\ModBisect\Console\Commands;

use Illuminate\Console\Command;
use Xolli\ModBisect\Models\BisectRun;
use Xolli\ModBisect\Services\RunEngine;

/**
 * Runs every minute: starts again the hunts whose chain of steps was lost, for example when the
 * queue worker restarted or Redis was flushed.
 */
class ResumeRunsCommand extends Command
{
    protected $signature = 'mod-bisect:resume';

    protected $description = 'Resume Mod Bisect hunts that stopped moving';

    public function handle(RunEngine $engine): int
    {
        $stalled = BisectRun::query()
            ->whereIn('status', BisectRun::ACTIVE)
            ->where(fn ($query) => $query->whereNull('ticked_at')->orWhere('ticked_at', '<', now()->subSeconds(90)))
            ->get();

        foreach ($stalled as $run) {
            $engine->kick($run);
            $this->info("Resumed hunt {$run->id}.");
        }

        return self::SUCCESS;
    }
}
