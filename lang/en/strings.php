<?php

return [
    'navigation' => 'Mod Bisect',
    'title' => 'Find the broken mod',

    'intro' => [
        'title' => 'Which mod breaks your server?',
        'text' => 'Mod Bisect finds it for you. It turns half of the mods off, starts the server and watches what happens, then keeps the half with the problem and starts again. With 150 mods, about 10 restarts are enough. Every mod is put back at the end.',
        'steps' => [
            'scan' => ['title' => 'Scan the mods', 'text' => 'It reads the mod folder, and the mods each mod needs, so a mod is never tested without its libraries.'],
            'bisect' => ['title' => 'Split and restart', 'text' => 'Half of the suspects are moved aside, the server restarts. A crash or an error line means the problem is still there.'],
            'result' => ['title' => 'The culprit', 'text' => 'You get the mod, or the mods that only break together, with the console of the crash. Everything is put back.'],
        ],
    ],

    'common' => [
        'back' => 'Back',
        'cancel' => 'Cancel',
    ],

    'presets' => [
        'minecraft-mods' => 'Minecraft mods (Fabric, Quilt, Forge, NeoForge)',
        'minecraft-plugins' => 'Minecraft plugins (Paper, Spigot, Bukkit)',
        'bepinex' => 'BepInEx (Valheim, V Rising, Lethal Company…)',
        'oxide' => 'Rust: uMod / Oxide plugins',
        'carbon' => 'Rust: Carbon plugins',
        'custom' => 'Another folder',
    ],

    'setup' => [
        'title' => 'New hunt',
        'no_permission' => 'You can see past hunts, but starting one needs the permissions to start and stop the server and to create and change files.',
        'preset' => 'Game',
        'folder' => 'Mod folder',
        'folder_help' => 'From the root of the server.',
        'folder_invalid' => 'Choose a folder inside the server.',
        'pattern' => 'Files',
        'pattern_help' => 'Which entries are mods, separated by commas. "*" also takes folders.',
        'mode' => 'How to tell if the problem is there',
        'modes' => [
            'auto' => 'Automatic',
            'auto_help' => 'Crash, error line or no start',
            'manual' => 'I test myself',
            'manual_help' => 'For bugs you see in game',
        ],
        'errors' => 'Console lines that mean "problem"',
        'errors_help' => 'One per line. Plain text, or a regular expression between slashes like /Error.*Mixin/i. A crash is always a problem.',
        'stable' => 'Must stay up for',
        'stable_help' => 'After it says it is ready. A test passes only then.',
        'timeout' => 'Start timeout',
        'timeout_help' => 'Not ready after this time: problem.',
        'repeats' => 'Check working tests',
        'repeats_option' => '{1} Once|[2,*] :n times',
        'repeats_help' => 'For problems that do not happen every time.',
        'alive_ok' => 'A server still running at the timeout counts as working',
        'alive_ok_help' => 'For eggs that never tell Pelican they are ready.',
        'dependencies' => 'Keep the mods each mod needs',
        'dependencies_help' => 'Read from the mods themselves. Recommended.',
        'backup' => 'Make a backup first',
        'backup_help' => 'Uses one backup slot of the server.',
        'scan' => 'Scan the mods',
    ],

    'scan' => [
        'title' => 'Scanning the mods…',
        'listing' => 'Reading the folder :folder…',
        'reading' => 'Reading the mods: :done of :total',
    ],

    'ready' => [
        'title' => ':count mods found',
        'summary' => 'In :folder. :links links between mods were found: a mod is always tested with the mods it needs.',
        'start' => 'Start the hunt',
        'confirm' => 'The server will be stopped and started about :tests times. Players will be disconnected. Start?',
        'stats' => [
            'mods' => 'Mods',
            'pinned' => 'Always on',
            'tests' => 'Restarts needed',
            'mode' => 'Detection',
        ],
        'warning' => 'The server will be stopped and restarted about :tests times, and players will be disconnected. The mods that are turned off wait in the .mod-bisect folder and all go back at the end, even if you stop the hunt.',
        'warning_manual' => 'For each of the :tests tests, the server restarts with some of the mods. Join it, check if the problem is there and answer here. Every mod goes back at the end, even if you stop the hunt.',
        'pin_help' => 'Tick the mods that must never be turned off, like a library the server cannot start without.',
        'search' => 'Search a mod',
        'always_on' => 'Always on',
        'mod' => 'Mod',
        'version' => 'Version',
        'needs' => 'Needs',
        'folder' => 'folder',
        'all_pinned' => 'Leave at least one mod not ticked: there is nothing to search otherwise.',
    ],

    'ask' => [
        'title' => 'Test :number: your turn',
        'text' => 'The server is starting with :on of :total mods. Join it, check if the problem is there, then answer.',
        'problem' => 'The problem is still there',
        'fine' => 'It works',
        'list' => 'The :on mods that are on',
    ],

    'run' => [
        'title' => 'Hunt in progress',
        'restoring_title' => 'Putting every mod back',
        'abort' => 'Stop the hunt',
        'abort_confirm' => 'Stop the hunt? Every mod will be put back where it was.',
        'stats' => [
            'tests' => 'Tests done',
            'left' => 'Tests left',
            'suspects' => 'Suspects',
            'on' => 'Mods on now',
        ],
        'phases' => [
            'backup' => 'Making a backup before starting…',
            'next' => 'Choosing the next mods to test…',
            'stopping' => 'Test :number: stopping the server (:state)…',
            'applying' => 'Test :number: moving the mods…',
            'watching' => 'Test :number: starting the server (:state)…',
            'stable' => 'Ready, watching for :seconds s of :target s…',
            'asking' => 'Waiting for your answer.',
            'restoring' => 'Stopping the server and putting every mod back…',
        ],
        'retrying' => 'Retrying, the server did not answer: :message',
    ],

    'states' => [
        'starting' => 'starting',
        'running' => 'running',
        'stopping' => 'stopping',
        'offline' => 'stopped',
        'exited' => 'stopped',
        'created' => 'stopped',
        'dead' => 'stopped',
        'restarting' => 'restarting',
        'paused' => 'paused',
        'removing' => 'removing',
        'missing' => 'missing',
    ],

    'tests' => [
        'title' => 'Tests',
        'empty' => 'The first test is on its way: all the mods, to check that the problem shows up.',
        'mods' => 'Mods on',
        'result' => 'Result',
        'duration' => 'Time',
        'on' => ':on of :total',
        'none' => 'none',
        'reasons' => [
            'crash' => 'Crashed',
            'restarted' => 'Crashed and restarted',
            'error_line' => 'Error in the console',
            'timeout' => 'Never finished starting',
            'stable' => 'Started and stayed up',
            'alive' => 'Still running at the timeout',
            'user_problem' => 'You saw the problem',
            'user_ok' => 'You said it works',
        ],
    ],

    'result' => [
        'found_title' => '{1} Found it: this mod is the problem|[2,*] Found it: these :count mods break together',
        'found_text' => 'Found in :tests tests and about :minutes min.',
        'together' => 'Each of them works without the other: the problem only shows up when they are all on.',
        'needs' => 'Needs:',
        'console' => 'Console of test :number',
        'disable' => '{1} Turn this mod off|[2,*] Turn these mods off',
        'disable_confirm' => 'Move them to :folder? The server will start without them. You can put them back from the file manager.',
        'disabled_title' => 'Turned off',
        'disabled_body' => 'Moved to :folder.',
        'disable_failed' => 'The mods could not be moved. Check the file manager.',
        'new' => 'New hunt',
        'restored' => 'Every mod was put back where it was. The server is stopped.',
    ],

    'outcome' => [
        'not_reproduced' => [
            'title' => 'The problem did not show up',
            'text' => 'With every mod on, the server started and stayed up, so there was nothing to search. If the problem only happens sometimes, check working tests 2 or 3 times. If it happens in game, choose "I test myself". Every mod was put back.',
        ],
        'not_mods' => [
            'title' => 'The problem is not in these mods',
            'text' => 'The problem was still there with every mod of the folder turned off (except the ones always on). Look at the always-on mods, the configuration or the world. Every mod was put back.',
        ],
    ],

    'failed' => [
        'title' => 'The hunt stopped',
    ],

    'errors' => [
        'conflict' => 'The server became unavailable (suspended, reinstalling, restoring a backup or moving). Every mod was put back.',
        'no_folder' => 'This folder does not exist on the server.',
        'no_mods' => 'No mod was found in this folder with these files.',
        'too_many' => 'More than 2000 entries in this folder: choose a smaller folder or another file pattern.',
        'backup_failed' => 'The backup could not be made (no backup slot left, or it failed). Start again without the backup, or free a slot.',
        'daemon' => 'The node did not answer for a while. The mods that were moved go back at the next scan.',
    ],

    'aborted' => [
        'title' => 'Hunt stopped',
        'text' => 'Every mod was put back where it was.',
    ],

    'history' => [
        'title' => 'Past hunts (:count)',
        'date' => 'Date',
        'result' => 'Result',
        'tests' => 'Tests',
        'by' => 'By',
        'status' => [
            'aborted' => 'Stopped',
            'failed' => 'Failed',
        ],
    ],

    'notify' => [
        'title' => 'Mod Bisect: :server',
        'found' => '{1} The problem is :mods.|[2,*] The problem comes from :mods together.',
        'failed' => 'The hunt stopped: :error',
        'stopped' => 'Every mod was put back. The server is stopped.',
    ],
];
