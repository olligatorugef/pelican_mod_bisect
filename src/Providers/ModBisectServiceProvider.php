<?php

namespace Xolli\ModBisect\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;
use Xolli\ModBisect\Mcp\ModBisectTools;
use Xolli\ModBisect\Support\Permissions;

class ModBisectServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Our subuser permissions, in Server → Users next to the panel's own.
        Permissions::register();

        // The activity log reads its texts from the panel's activity.php: ours is merged into it.
        $this->callAfterResolving('translator', function ($translator) {
            $translator->addPath(dirname(__DIR__, 2) . '/resources/activity-lang');
        });
    }

    public function boot(): void
    {
        // With the Pelican MCP plugin installed, add our tools through its documented extension point.
        $registry = 'Xolli\\PelicanMcp\\Mcp\\ToolRegistry';
        if (class_exists($registry) && property_exists($registry, 'groups') && !in_array(ModBisectTools::class, $registry::$groups, true)) {
            $registry::$groups[] = ModBisectTools::class;
        }

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule) {
            $schedule->command('mod-bisect:resume')->everyMinute()->withoutOverlapping();
        });
    }
}
