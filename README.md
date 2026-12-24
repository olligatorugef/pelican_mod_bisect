<p align="center"><img src="https://raw.githubusercontent.com/olligatorugef/pelican_mod_bisect/main/docs/icon.png" width="96" alt="Mod Bisect"></p>

<h1 align="center">Mod Bisect for Pelican Panel</h1>

<p align="center"><b>Finds the mod that crashes your server, on its own.</b><br>
It turns half of the mods off, restarts the server, watches the console, and repeats until only the culprit is left.</p>

<p align="center">
  <a href="https://github.com/olligatorugef/pelican_mod_bisect/blob/main/README.fr.md">Français</a> ·
  <a href="#install">Install</a> ·
  <a href="#how-it-works">How it works</a> ·
  <a href="#games">Games</a>
</p>

<p align="center"><img src="https://raw.githubusercontent.com/olligatorugef/pelican_mod_bisect/main/docs/result.png" width="820" alt="A culprit found by Mod Bisect"></p>

---

Your modded server crashes at startup and you have 150 mods. The usual answer is to remove half of them, restart, check, put some back… for hours. Mod Bisect does exactly that for you, from the server panel, while you do something else. With 150 mods it takes about 12 restarts.

## Features

- **Automatic**: a crash, a line of the console (`---- Minecraft Crash Report ----`, `Mixin apply failed`, your own text or regex) or a server that never finishes starting means "the problem is there".
- **"I test myself" mode** for bugs you only see in game: the server restarts with some mods, you join and click *The problem is still there* or *It works*.
- **Finds mods that only break together**: when neither half fails alone, it searches each half with the other one on, and reports the pair (or more).
- **Never tests a mod without its libraries**: it reads the dependencies from the mods themselves (Fabric, Quilt, Forge, NeoForge, Paper and Bukkit plugins, Thunderstore packages), including mods bundled inside other mods.
- **Always on**: tick the mods that must never be turned off.
- **Safe**: turned-off mods wait in a `.mod-bisect` folder and **every mod goes back** at the end, when you stop the hunt, and even after a crash of the panel or the node (they go back at the next scan). An optional backup can be made first.
- **Live page**: tests done and left, suspects remaining, server state, console of the crash, and a list of every test.
- **One click to turn the culprit off** (moved to `mods-disabled`), a notification when the hunt ends, an entry in the activity log.
- **Respects permissions**: subusers need the permissions to start and stop the server and to create and change files. Others can only see the results.
- English and French.

<p align="center"><img src="https://raw.githubusercontent.com/olligatorugef/pelican_mod_bisect/main/docs/running.png" width="820" alt="A hunt in progress"></p>

## Permissions and Pelican MCP

The plugin adds its own subuser permissions in **Server → Users**, on top of the panel's file and power permissions. Server owners and admins always have them.

| Permission | Allows | Also needs |
| --- | --- | --- |
| `mod-bisect.view` | Open Mod Bisect, follow hunts and results | File: read |
| `mod-bisect.run` | Start, answer and stop hunts | File: update and create, Control: start and stop |
| `mod-bisect.disable` | Move the culprits into a disabled folder | `mod-bisect.run` |

With the [Pelican MCP](https://github.com/olligatorugef/pelican_mcp) plugin installed, AI assistants also get `bisect_status` (scope `files:read`), and `bisect_scan`, `bisect_start`, `bisect_answer`, `bisect_stop` (scope `files:write`), with the same permissions.

## Install

From the Pelican Hub, or by hand on the panel server:

```bash
cd /var/www/pelican/plugins
git clone https://github.com/olligatorugef/pelican_mod_bisect mod-bisect
chown -R www-data:www-data mod-bisect
cd /var/www/pelican && sudo -u www-data php artisan p:plugin:install mod-bisect
```

It needs the panel's **queue worker** (the `pelican-queue` service of the standard install) and the **scheduler** (the cron job that runs `php artisan schedule:run`). A hunt moves on in the queue, one step every 3 seconds, so you can close the page.

Then open a server: **Mod Bisect** is in its menu.

## How it works

1. **Scan**: reads the mod folder, the name, version and dependencies of each mod.
2. **Check**: all mods on, the problem must show up. Then no mod on (except the ones always on), the problem must go away. Otherwise there is nothing to search, and it tells you why.
3. **Split**: half of the suspects are moved to `.mod-bisect/`, the server restarts. Problem still there? The culprit is in the half that was on. Gone? It is in the other half.
4. **Repeat** until one mod is left, or a small group of mods that only break together.
5. **Put back**: every mod returns to its folder. The server is left stopped, so you decide what to do.

A test passes when the server says it is ready (the "done" line of its egg) and stays up for the time you choose (30 s by default). It fails on a crash, a console line from your list, or no start before the timeout.

| Mods | Restarts (one culprit) |
|---:|---:|
| 20 | ≈ 9 |
| 64 | ≈ 11 |
| 150 | ≈ 12 |
| 300 | ≈ 15 |

## Games

| Preset | Folder | Dependencies read from |
|---|---|---|
| Minecraft mods | `mods/*.jar` | `fabric.mod.json`, `quilt.mod.json`, `mods.toml`, `neoforge.mods.toml`, bundled jars |
| Minecraft plugins | `plugins/*.jar` | `plugin.yml`, `paper-plugin.yml` |
| BepInEx (Valheim, V Rising, Lethal Company…) | `BepInEx/plugins/*` | Thunderstore `manifest.json` |
| Rust uMod / Oxide | `oxide/plugins/*.cs` | none |
| Rust Carbon | `carbon/plugins/*.cs` | none |
| Any other folder | your folder and pattern | none |

The game is guessed from the folders of the server, and every setting can be changed.

## Settings

Per hunt, on the page: folder, file pattern, mode, console lines that mean "problem", how long the server must stay up, start timeout, how many times to check a working test (for problems that do not happen every time), backup first.

Panel-wide, in `config/mod-bisect.php`: step interval, stop timeout before a kill, largest mod file read, hunts kept per server, default settings and the console lines of each preset.

## Safety notes

- Players are disconnected at each restart: run it when the server is down anyway, or on a copy.
- Mod Bisect only moves files of the mod folder, to `.mod-bisect/` and back. It deletes nothing.
- If the server is suspended, reinstalled, restored or transferred during a hunt, the hunt stops and puts the mods back.

## License

MIT, by X_olli.
