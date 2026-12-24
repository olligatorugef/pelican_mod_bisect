<p align="center"><img src="https://raw.githubusercontent.com/olligatorugef/pelican_mod_bisect/main/docs/icon.png" width="96" alt="Mod Bisect"></p>

<h1 align="center">Mod Bisect pour Pelican Panel</h1>

<p align="center"><b>Trouve tout seul le mod qui fait planter votre serveur.</b><br>
Il désactive la moitié des mods, redémarre le serveur, surveille la console, et recommence jusqu'à isoler le coupable.</p>

<p align="center">
  <a href="https://github.com/olligatorugef/pelican_mod_bisect/blob/main/README.md">English</a> ·
  <a href="#installation">Installation</a> ·
  <a href="#fonctionnement">Fonctionnement</a> ·
  <a href="#jeux">Jeux</a>
</p>

<p align="center"><img src="https://raw.githubusercontent.com/olligatorugef/pelican_mod_bisect/main/docs/result.fr.png" width="820" alt="Un coupable trouvé par Mod Bisect"></p>

---

Votre serveur moddé plante au démarrage et vous avez 150 mods. D'habitude, on en retire la moitié, on redémarre, on vérifie, on en remet… pendant des heures. Mod Bisect fait exactement ça à votre place, depuis le panel, pendant que vous faites autre chose. Avec 150 mods, il faut environ 12 redémarrages.

## Fonctionnalités

- **Automatique** : un crash, une ligne de la console (`---- Minecraft Crash Report ----`, `Mixin apply failed`, votre propre texte ou expression régulière) ou un serveur qui ne finit jamais de démarrer signale le problème.
- **Mode « Je teste moi-même »** pour les bugs visibles seulement en jeu : le serveur redémarre avec une partie des mods, vous vous connectez et cliquez *Le problème est toujours là* ou *Ça marche*.
- **Trouve les mods qui ne plantent qu'ensemble** : quand aucune moitié ne plante seule, il cherche dans chaque moitié avec l'autre activée, et donne la paire (ou plus).
- **Ne teste jamais un mod sans ses bibliothèques** : il lit les dépendances dans les mods eux-mêmes (Fabric, Quilt, Forge, NeoForge, plugins Paper et Bukkit, paquets Thunderstore), y compris les mods inclus dans d'autres mods.
- **Toujours actif** : cochez les mods à ne jamais désactiver.
- **Sans risque** : les mods désactivés attendent dans un dossier `.mod-bisect` et **tous les mods reviennent** à la fin, quand vous arrêtez la recherche, et même après une panne du panel ou du nœud (ils reviennent à l'analyse suivante). Une sauvegarde peut être faite avant.
- **Page en direct** : tests faits et restants, suspects restants, état du serveur, console du crash et liste de tous les tests.
- **Un clic pour désactiver le coupable** (déplacé dans `mods-disabled`), une notification à la fin, une entrée dans le journal d'activité.
- **Respecte les permissions** : les sous-utilisateurs doivent pouvoir démarrer et arrêter le serveur, et créer et modifier des fichiers. Les autres voient seulement les résultats.
- Français et anglais.

<p align="center"><img src="https://raw.githubusercontent.com/olligatorugef/pelican_mod_bisect/main/docs/running.fr.png" width="820" alt="Une recherche en cours"></p>

## Permissions et Pelican MCP

Le plugin ajoute ses propres permissions de sous-utilisateur dans **Serveur → Utilisateurs**, en plus des permissions fichiers et alimentation du panel. Le propriétaire du serveur et les admins les ont toujours.

| Permission | Permet | Demande aussi |
| --- | --- | --- |
| `mod-bisect.view` | Ouvrir Mod Bisect, suivre les recherches et résultats | Fichier : lire |
| `mod-bisect.run` | Lancer, répondre et arrêter les recherches | Fichier : modifier et créer, Contrôle : démarrer et arrêter |
| `mod-bisect.disable` | Déplacer les coupables dans un dossier désactivé | `mod-bisect.run` |

Avec le plugin [Pelican MCP](https://github.com/olligatorugef/pelican_mcp), les assistants IA reçoivent aussi `bisect_status` (scope `files:read`), et `bisect_scan`, `bisect_start`, `bisect_answer`, `bisect_stop` (scope `files:write`), avec les mêmes permissions.

## Installation

Depuis le Hub Pelican, ou à la main sur le serveur du panel :

```bash
cd /var/www/pelican/plugins
git clone https://github.com/olligatorugef/pelican_mod_bisect mod-bisect
chown -R www-data:www-data mod-bisect
cd /var/www/pelican && sudo -u www-data php artisan p:plugin:install mod-bisect
```

Il faut le **worker de file d'attente** du panel (le service `pelican-queue` de l'installation standard) et le **planificateur** (la tâche cron qui lance `php artisan schedule:run`). La recherche avance dans la file d'attente, une étape toutes les 3 secondes : vous pouvez fermer la page.

Ouvrez ensuite un serveur : **Mod Bisect** est dans son menu.

## Fonctionnement

1. **Analyse** : lecture du dossier des mods, avec le nom, la version et les dépendances de chacun.
2. **Vérification** : tous les mods actifs, le problème doit apparaître. Puis aucun mod (sauf ceux toujours actifs), le problème doit disparaître. Sinon, il n'y a rien à chercher et il vous explique pourquoi.
3. **Coupe** : la moitié des suspects va dans `.mod-bisect/`, le serveur redémarre. Le problème est toujours là ? Le coupable est dans la moitié active. Il a disparu ? Il est dans l'autre.
4. **Recommence** jusqu'à ce qu'il reste un mod, ou un petit groupe de mods qui ne plantent qu'ensemble.
5. **Remise en place** : tous les mods retournent dans leur dossier. Le serveur reste arrêté, vous décidez de la suite.

Un test réussit quand le serveur annonce qu'il est prêt (la ligne « done » de son egg) et tient le temps choisi (30 s par défaut). Il échoue sur un crash, une ligne de console de votre liste, ou pas de démarrage avant le délai.

| Mods | Redémarrages (un coupable) |
|---:|---:|
| 20 | ≈ 9 |
| 64 | ≈ 11 |
| 150 | ≈ 12 |
| 300 | ≈ 15 |

## Jeux

| Préréglage | Dossier | Dépendances lues dans |
|---|---|---|
| Mods Minecraft | `mods/*.jar` | `fabric.mod.json`, `quilt.mod.json`, `mods.toml`, `neoforge.mods.toml`, jars inclus |
| Plugins Minecraft | `plugins/*.jar` | `plugin.yml`, `paper-plugin.yml` |
| BepInEx (Valheim, V Rising, Lethal Company…) | `BepInEx/plugins/*` | `manifest.json` Thunderstore |
| Rust uMod / Oxide | `oxide/plugins/*.cs` | aucune |
| Rust Carbon | `carbon/plugins/*.cs` | aucune |
| N'importe quel dossier | votre dossier et votre filtre | aucune |

Le jeu est deviné d'après les dossiers du serveur, et chaque réglage peut être changé.

## Réglages

Pour chaque recherche, sur la page : dossier, filtre de fichiers, mode, lignes de console qui signalent le problème, durée pendant laquelle le serveur doit tenir, délai de démarrage, nombre de vérifications d'un test réussi (pour les problèmes qui n'arrivent pas à chaque fois), sauvegarde avant.

Pour tout le panel, dans `config/mod-bisect.php` : intervalle entre les étapes, délai d'arrêt avant de forcer, plus gros fichier lu, nombre de recherches gardées par serveur, réglages par défaut et lignes de console de chaque préréglage.

## Précautions

- Les joueurs sont déconnectés à chaque redémarrage : lancez-le quand le serveur est de toute façon en panne, ou sur une copie.
- Mod Bisect déplace seulement les fichiers du dossier des mods, vers `.mod-bisect/` et retour. Il ne supprime rien.
- Si le serveur est suspendu, réinstallé, restauré ou transféré pendant une recherche, elle s'arrête et remet les mods en place.

## Licence

MIT, par X_olli.
