<?php

namespace Xolli\ModBisect\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;

class ModBisectServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // The activity log reads its texts from the panel's activity.php: ours is merged into it.
        $this->callAfterResolving('translator', function ($translator) {
            $translator->addPath(dirname(__DIR__, 2) . '/resources/activity-lang');
        });
    }

    public function boot(): void
    {
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule) {
            $schedule->command('mod-bisect:resume')->everyMinute()->withoutOverlapping();
        });
    }
}
