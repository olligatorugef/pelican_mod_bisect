<?php

return [
    // How often a running hunt looks at the server, in seconds.
    'tick_seconds' => (int) env('MOD_BISECT_TICK_SECONDS', 3),

    // Largest mod file read to find its name and the mods it needs.
    'max_inspect_bytes' => 64 * 1024 * 1024,

    // Mod files read per step while scanning.
    'inspect_per_tick' => 12,

    // Seconds to wait for the server to stop before it is killed.
    'stop_timeout' => 90,

    // Defaults of the hunt settings.
    'defaults' => [
        'start_timeout' => 300,
        'stable_seconds' => 30,
        'repeats' => 1,
    ],

    // Hunts kept per server.
    'keep_runs' => 10,

    // Folder of the server where turned-off mods wait during a hunt.
    'quarantine' => '.mod-bisect',

    // Lines in the console that mean "the problem is there". Plain text, or /regex/.
    'presets' => [
        'minecraft-mods' => [
            'folder' => 'mods',
            'pattern' => '*.jar',
            'inspect' => 'jar',
            'errors' => [
                '---- Minecraft Crash Report ----',
                'Exception in server tick loop',
                'Failed to start the minecraft server',
                'Incompatible mods found',
                'Mod resolution failed',
                'LoadingFailedException',
                'Missing or unsupported mandatory dependencies',
                'Encountered an unexpected exception',
                'Crash report saved to',
                'Mixin apply failed',
            ],
        ],
        'minecraft-plugins' => [
            'folder' => 'plugins',
            'pattern' => '*.jar',
            'inspect' => 'jar',
            'errors' => [
                '---- Minecraft Crash Report ----',
                'Exception in server tick loop',
                'Error occurred while enabling',
                'Could not load \'plugins/',
                '/Could not load plugin/i',
            ],
        ],
        'bepinex' => [
            'folder' => 'BepInEx/plugins',
            'pattern' => '*',
            'inspect' => 'thunderstore',
            'errors' => [
                '/\[(Error|Fatal)\s*:\s*BepInEx\]/',
                'Unhandled exception',
            ],
        ],
        'oxide' => [
            'folder' => 'oxide/plugins',
            'pattern' => '*.cs',
            'inspect' => null,
            'errors' => [
                'Error while compiling',
                '/Failed to (load|initialize) plugin/i',
            ],
        ],
        'carbon' => [
            'folder' => 'carbon/plugins',
            'pattern' => '*.cs',
            'inspect' => null,
            'errors' => [
                '/Failed (compiling|to load)/i',
            ],
        ],
        'custom' => [
            'folder' => '',
            'pattern' => '*',
            'inspect' => null,
            'errors' => [],
        ],
    ],
];
