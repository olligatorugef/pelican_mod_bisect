<?php

namespace Xolli\ModBisect\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Cache;
use Xolli\ModBisect\Models\BisectRun;
use Xolli\ModBisect\Services\RunEngine;

/**
 * One step of a hunt, then the next one a few seconds later. The token makes sure a hunt never
 * has two chains of steps: starting a new chain changes it and the old one stops by itself.
 */
class TickRun implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 1;

    public int $timeout = 120;

    public function __construct(public int $runId, public string $token) {}

    public function handle(RunEngine $engine): void
    {
        $lock = Cache::lock('mod-bisect:run:' . $this->runId, 110);

        if (!$lock->get()) {
            return;
        }

        try {
            $run = BisectRun::query()->find($this->runId);

            if ($run === null || $run->tick_token !== $this->token || !$run->isActive()) {
                return;
            }

            $again = $engine->tick($run);
        } finally {
            $lock->release();
        }

        if ($again && $run->fresh()?->tick_token === $this->token) {
            self::dispatch($this->runId, $this->token)->delay(now()->addSeconds(max(1, (int) config('mod-bisect.tick_seconds', 3))));
        }
    }
}
