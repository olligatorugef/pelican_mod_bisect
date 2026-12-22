<?php

return [
    'navigation' => 'Mod Bisect',
    'title' => 'Trouver le mod qui plante',

    'intro' => [
        'title' => 'Quel mod casse votre serveur ?',
        'text' => 'Mod Bisect le trouve pour vous. Il désactive la moitié des mods, démarre le serveur et regarde ce qui se passe, puis garde la moitié qui pose problème et recommence. Avec 150 mods, une dizaine de redémarrages suffit. Tous les mods sont remis en place à la fin.',
        'steps' => [
            'scan' => ['title' => 'Analyse des mods', 'text' => 'Il lit le dossier des mods et les dépendances de chacun : un mod n\'est jamais testé sans ses bibliothèques.'],
            'bisect' => ['title' => 'Couper et redémarrer', 'text' => 'La moitié des suspects est mise de côté et le serveur redémarre. Un crash ou une ligne d\'erreur veut dire que le problème est toujours là.'],
            'result' => ['title' => 'Le coupable', 'text' => 'Vous obtenez le mod, ou les mods qui ne plantent qu\'ensemble, avec la console du crash. Tout est remis en place.'],
        ],
    ],

    'common' => [
        'back' => 'Retour',
        'cancel' => 'Annuler',
    ],

    'presets' => [
        'minecraft-mods' => 'Mods Minecraft (Fabric, Quilt, Forge, NeoForge)',
        'minecraft-plugins' => 'Plugins Minecraft (Paper, Spigot, Bukkit)',
        'bepinex' => 'BepInEx (Valheim, V Rising, Lethal Company…)',
        'oxide' => 'Rust : plugins uMod / Oxide',
        'carbon' => 'Rust : plugins Carbon',
        'custom' => 'Un autre dossier',
    ],

    'setup' => [
        'title' => 'Nouvelle recherche',
        'no_permission' => 'Vous pouvez voir les recherches passées, mais en lancer une demande les permissions de démarrer et d\'arrêter le serveur, et de créer et modifier des fichiers.',
        'preset' => 'Jeu',
        'folder' => 'Dossier des mods',
        'folder_help' => 'Depuis la racine du serveur.',
        'folder_invalid' => 'Choisissez un dossier du serveur.',
        'pattern' => 'Fichiers',
        'pattern_help' => 'Les éléments qui sont des mods, séparés par des virgules. « * » prend aussi les dossiers.',
        'mode' => 'Comment savoir si le problème est là',
        'modes' => [
            'auto' => 'Automatique',
            'auto_help' => 'Crash, ligne d\'erreur ou pas de démarrage',
            'manual' => 'Je teste moi-même',
            'manual_help' => 'Pour les bugs visibles en jeu',
        ],
        'errors' => 'Lignes de console qui signalent le problème',
        'errors_help' => 'Une par ligne. Du texte simple, ou une expression régulière entre barres comme /Error.*Mixin/i. Un crash est toujours un problème.',
        'stable' => 'Doit tenir pendant',
        'stable_help' => 'Après avoir annoncé qu\'il est prêt. Le test ne réussit qu\'à ce moment-là.',
        'timeout' => 'Délai de démarrage',
        'timeout_help' => 'Pas prêt après ce délai : problème.',
        'repeats' => 'Vérifier les tests réussis',
        'repeats_option' => '{1} Une fois|[2,*] :n fois',
        'repeats_help' => 'Pour les problèmes qui n\'arrivent pas à chaque fois.',
        'alive_ok' => 'Un serveur toujours lancé à la fin du délai compte comme fonctionnel',
        'alive_ok_help' => 'Pour les eggs qui ne signalent jamais à Pelican qu\'ils sont prêts.',
        'dependencies' => 'Garder les mods dont chaque mod a besoin',
        'dependencies_help' => 'Lu dans les mods eux-mêmes. Recommandé.',
        'backup' => 'Faire une sauvegarde avant',
        'backup_help' => 'Utilise un emplacement de sauvegarde du serveur.',
        'scan' => 'Analyser les mods',
    ],

    'scan' => [
        'title' => 'Analyse des mods…',
        'listing' => 'Lecture du dossier :folder…',
        'reading' => 'Lecture des mods : :done sur :total',
    ],

    'ready' => [
        'title' => ':count mods trouvés',
        'summary' => 'Dans :folder. :links liens entre mods trouvés : un mod est toujours testé avec ceux dont il a besoin.',
        'start' => 'Lancer la recherche',
        'confirm' => 'Le serveur sera arrêté et redémarré environ :tests fois. Les joueurs seront déconnectés. Lancer ?',
        'stats' => [
            'mods' => 'Mods',
            'pinned' => 'Toujours actifs',
            'tests' => 'Redémarrages',
            'mode' => 'Détection',
        ],
        'warning' => 'Le serveur sera arrêté et redémarré environ :tests fois, et les joueurs seront déconnectés. Les mods désactivés attendent dans le dossier .mod-bisect et reviennent tous à la fin, même si vous arrêtez la recherche.',
        'warning_manual' => 'À chacun des :tests tests, le serveur redémarre avec une partie des mods. Connectez-vous, vérifiez si le problème est là et répondez ici. Tous les mods reviennent à la fin, même si vous arrêtez la recherche.',
        'pin_help' => 'Cochez les mods à ne jamais désactiver, comme une bibliothèque sans laquelle le serveur ne démarre pas.',
        'search' => 'Chercher un mod',
        'always_on' => 'Toujours actif',
        'mod' => 'Mod',
        'version' => 'Version',
        'needs' => 'A besoin de',
        'folder' => 'dossier',
        'all_pinned' => 'Laissez au moins un mod non coché : sinon, il n\'y a rien à chercher.',
    ],

    'ask' => [
        'title' => 'Test :number : à vous',
        'text' => 'Le serveur démarre avec :on mods sur :total. Connectez-vous, vérifiez si le problème est là, puis répondez.',
        'problem' => 'Le problème est toujours là',
        'fine' => 'Ça marche',
        'list' => 'Les :on mods actifs',
    ],

    'run' => [
        'title' => 'Recherche en cours',
        'restoring_title' => 'Remise en place des mods',
        'abort' => 'Arrêter la recherche',
        'abort_confirm' => 'Arrêter la recherche ? Tous les mods seront remis à leur place.',
        'stats' => [
            'tests' => 'Tests faits',
            'left' => 'Tests restants',
            'suspects' => 'Suspects',
            'on' => 'Mods actifs',
        ],
        'phases' => [
            'backup' => 'Sauvegarde avant de commencer…',
            'next' => 'Choix des prochains mods à tester…',
            'stopping' => 'Test :number : arrêt du serveur (:state)…',
            'applying' => 'Test :number : déplacement des mods…',
            'watching' => 'Test :number : démarrage du serveur (:state)…',
            'stable' => 'Prêt, surveillance : :seconds s sur :target s…',
            'asking' => 'En attente de votre réponse.',
            'restoring' => 'Arrêt du serveur et remise en place des mods…',
        ],
        'retrying' => 'Nouvel essai, le serveur n\'a pas répondu : :message',
    ],

    'states' => [
        'starting' => 'démarrage',
        'running' => 'lancé',
        'stopping' => 'arrêt',
        'offline' => 'arrêté',
        'exited' => 'arrêté',
        'created' => 'arrêté',
        'dead' => 'arrêté',
        'restarting' => 'redémarrage',
        'paused' => 'en pause',
        'removing' => 'suppression',
        'missing' => 'introuvable',
    ],

    'tests' => [
        'title' => 'Tests',
        'empty' => 'Le premier test arrive : tous les mods, pour vérifier que le problème apparaît.',
        'mods' => 'Mods actifs',
        'result' => 'Résultat',
        'duration' => 'Durée',
        'on' => ':on sur :total',
        'none' => 'aucun',
        'reasons' => [
            'crash' => 'A planté',
            'restarted' => 'A planté et redémarré',
            'error_line' => 'Erreur dans la console',
            'timeout' => 'N\'a jamais fini de démarrer',
            'stable' => 'A démarré et a tenu',
            'alive' => 'Toujours lancé à la fin du délai',
            'user_problem' => 'Vous avez vu le problème',
            'user_ok' => 'Vous avez dit que ça marche',
        ],
    ],

    'result' => [
        'found_title' => '{1} Trouvé : ce mod est le problème|[2,*] Trouvé : ces :count mods plantent ensemble',
        'found_text' => 'Trouvé en :tests tests et environ :minutes min.',
        'together' => 'Chacun marche sans les autres : le problème n\'apparaît que quand ils sont tous actifs.',
        'needs' => 'A besoin de :',
        'console' => 'Console du test :number',
        'disable' => '{1} Désactiver ce mod|[2,*] Désactiver ces mods',
        'disable_confirm' => 'Les déplacer dans :folder ? Le serveur démarrera sans eux. Vous pourrez les remettre depuis le gestionnaire de fichiers.',
        'disabled_title' => 'Désactivé',
        'disabled_body' => 'Déplacé dans :folder.',
        'disable_failed' => 'Les mods n\'ont pas pu être déplacés. Vérifiez le gestionnaire de fichiers.',
        'new' => 'Nouvelle recherche',
        'restored' => 'Tous les mods ont été remis à leur place. Le serveur est arrêté.',
    ],

    'outcome' => [
        'not_reproduced' => [
            'title' => 'Le problème n\'est pas apparu',
            'text' => 'Avec tous les mods actifs, le serveur a démarré et a tenu : il n\'y avait rien à chercher. Si le problème n\'arrive que parfois, vérifiez les tests réussis 2 ou 3 fois. S\'il se voit en jeu, choisissez « Je teste moi-même ». Tous les mods ont été remis.',
        ],
        'not_mods' => [
            'title' => 'Le problème ne vient pas de ces mods',
            'text' => 'Le problème était toujours là avec tous les mods du dossier désactivés (sauf ceux toujours actifs). Regardez les mods toujours actifs, la configuration ou le monde. Tous les mods ont été remis.',
        ],
    ],

    'failed' => [
        'title' => 'La recherche s\'est arrêtée',
    ],

    'errors' => [
        'conflict' => 'Le serveur est devenu indisponible (suspendu, en réinstallation, en restauration ou en transfert). Tous les mods ont été remis.',
        'no_folder' => 'Ce dossier n\'existe pas sur le serveur.',
        'no_mods' => 'Aucun mod trouvé dans ce dossier avec ces fichiers.',
        'too_many' => 'Plus de 2000 éléments dans ce dossier : choisissez un dossier plus petit ou un autre filtre de fichiers.',
        'backup_failed' => 'La sauvegarde n\'a pas pu être faite (plus d\'emplacement libre, ou elle a échoué). Relancez sans sauvegarde, ou libérez un emplacement.',
        'daemon' => 'Le nœud n\'a pas répondu pendant un moment. Les mods déplacés reviendront à la prochaine analyse.',
    ],

    'aborted' => [
        'title' => 'Recherche arrêtée',
        'text' => 'Tous les mods ont été remis à leur place.',
    ],

    'history' => [
        'title' => 'Recherches passées (:count)',
        'date' => 'Date',
        'result' => 'Résultat',
        'tests' => 'Tests',
        'by' => 'Par',
        'status' => [
            'aborted' => 'Arrêtée',
            'failed' => 'Échouée',
        ],
    ],

    'notify' => [
        'title' => 'Mod Bisect : :server',
        'found' => '{1} Le problème vient de :mods.|[2,*] Le problème vient de :mods ensemble.',
        'failed' => 'La recherche s\'est arrêtée : :error',
        'stopped' => 'Tous les mods ont été remis. Le serveur est arrêté.',
    ],
];
