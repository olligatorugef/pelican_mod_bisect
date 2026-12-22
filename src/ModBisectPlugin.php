<?php

namespace Xolli\ModBisect;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Xolli\ModBisect\Filament\Server\Pages\ModBisect;

class ModBisectPlugin implements Plugin
{
    public function getId(): string
    {
        return 'mod-bisect';
    }

    public function register(Panel $panel): void
    {
        $panel->pages([ModBisect::class]);
    }

    public function boot(Panel $panel): void {}
}
