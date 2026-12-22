<?php

namespace Xolli\ModBisect\Support;

use Symfony\Component\Yaml\Yaml;
use Throwable;

/**
 * Reads the name, version, id and required mods of a mod from its own metadata:
 * Fabric, Quilt, Forge, NeoForge, Bukkit/Spigot/Paper plugins and Thunderstore packages.
 */
class ModInspector
{
    /** Ids that belong to the game or the loader, never to a mod in the folder. */
    private const BUILT_IN = [
        'minecraft', 'java', 'fabricloader', 'fabric-loader', 'quilt_loader', 'quilt_base', 'forge', 'neoforge',
        'fml', 'javafml', 'lowcodefml', 'mixinextras',
    ];

    /**
     * @return array{name: ?string, version: ?string, loader: ?string, ids: list<string>, requires: list<string>}
     */
    public static function empty(): array
    {
        return ['name' => null, 'version' => null, 'loader' => null, 'ids' => [], 'requires' => []];
    }

    /**
     * @return array{name: ?string, version: ?string, loader: ?string, ids: list<string>, requires: list<string>}
     */
    public static function fromJar(string $data, int $depth = 0): array
    {
        $info = self::empty();

        try {
            $zip = new ZipReader($data);
        } catch (Throwable) {
            return $info;
        }

        if (($json = self::json($zip->get('fabric.mod.json'))) !== null) {
            $info['loader'] = 'fabric';
            $info['name'] = self::text($json['name'] ?? null);
            $info['version'] = self::text($json['version'] ?? null);
            $info['ids'] = array_merge([self::text($json['id'] ?? null)], self::strings($json['provides'] ?? []));
            $info['requires'] = array_keys(is_array($json['depends'] ?? null) ? $json['depends'] : []);
            $nested = array_map(fn ($jar) => is_array($jar) ? ($jar['file'] ?? null) : null, (array) ($json['jars'] ?? []));
        } elseif (($json = self::json($zip->get('quilt.mod.json'))) !== null) {
            $loader = is_array($json['quilt_loader'] ?? null) ? $json['quilt_loader'] : [];
            $info['loader'] = 'quilt';
            $info['name'] = self::text($loader['metadata']['name'] ?? null);
            $info['version'] = self::text($loader['version'] ?? null);
            $info['ids'] = [self::text($loader['id'] ?? null)];

            foreach ((array) ($loader['provides'] ?? []) as $provided) {
                $info['ids'][] = self::text(is_array($provided) ? ($provided['id'] ?? null) : $provided);
            }

            foreach ((array) ($loader['depends'] ?? []) as $dependency) {
                if (is_array($dependency) && (($dependency['optional'] ?? false) || ($dependency['unless'] ?? null))) {
                    continue;
                }

                $info['requires'][] = self::text(is_array($dependency) ? ($dependency['id'] ?? null) : $dependency);
            }
        } elseif (($toml = $zip->get('META-INF/neoforge.mods.toml') ?? $zip->get('META-INF/mods.toml')) !== null) {
            $info = array_merge($info, self::fromModsToml($toml, $zip->has('META-INF/neoforge.mods.toml') ? 'neoforge' : 'forge'));

            if ($info['version'] === null || str_contains($info['version'], '${')) {
                $info['version'] = self::manifestVersion($zip->get('META-INF/MANIFEST.MF'));
            }

            $jarJar = self::json($zip->get('META-INF/jarjar/metadata.json'));
            $nested = array_map(fn ($jar) => is_array($jar) ? ($jar['path'] ?? null) : null, (array) ($jarJar['jars'] ?? []));
        } elseif (($yaml = $zip->get('paper-plugin.yml') ?? $zip->get('plugin.yml')) !== null) {
            $info = array_merge($info, self::fromPluginYaml($yaml, $zip->has('paper-plugin.yml') ? 'paper' : 'bukkit'));
        }

        // Mods bundled inside this one (Fabric API modules, jar-in-jar libraries) count as provided by it.
        if ($depth === 0) {
            foreach (array_slice(array_filter($nested ?? []), 0, 200) as $path) {
                $inner = $zip->get((string) $path, 16 * 1048576);

                if ($inner !== null) {
                    $info['ids'] = array_merge($info['ids'], self::fromJar($inner, 1)['ids']);
                }
            }
        }

        return self::clean($info);
    }

    /**
     * A Thunderstore package folder (r2modman, Thunderstore Mod Manager): BepInEx plugins of Valheim, V Rising, Lethal Company…
     *
     * @return array{name: ?string, version: ?string, loader: ?string, ids: list<string>, requires: list<string>}
     */
    public static function fromThunderstoreManifest(string $folder, string $manifest): array
    {
        $info = self::empty();
        $json = self::json($manifest);

        if ($json === null) {
            return $info;
        }

        $info['loader'] = 'thunderstore';
        $info['name'] = self::text($json['name'] ?? null);
        $info['version'] = self::text($json['version_number'] ?? null);
        $info['ids'] = [$folder, self::text($json['name'] ?? null)];

        foreach (self::strings($json['dependencies'] ?? []) as $dependency) {
            // "Author-Name-1.2.3": the folder of that package is usually "Author-Name".
            $package = preg_replace('/-\d+(\.\d+)*$/', '', $dependency);

            if (stripos($package, 'BepInExPack') !== false) {
                continue;
            }

            $info['requires'][] = $package;
        }

        return self::clean($info);
    }

    /**
     * @return array{name: ?string, version: ?string, loader: string, ids: list<string>, requires: list<string>}
     */
    private static function fromModsToml(string $toml, string $loader): array
    {
        $info = ['name' => null, 'version' => null, 'loader' => $loader, 'ids' => [], 'requires' => []];
        $section = null;
        $current = [];
        $blocks = [];

        foreach (preg_split('/\R/', $toml) as $line) {
            $line = trim(preg_replace('/(^|\s)#.*$/', '', $line));

            if (preg_match('/^\[\[\s*([^\]]+?)\s*\]\]$/', $line, $match)) {
                $blocks[] = [$section, $current];
                $section = $match[1];
                $current = [];
            } elseif (preg_match('/^\[[^\]]+\]$/', $line)) {
                $blocks[] = [$section, $current];
                $section = null;
                $current = [];
            } elseif ($section !== null && preg_match('/^([A-Za-z_]+)\s*=\s*(.+)$/', $line, $match)) {
                $value = trim($match[2]);
                $current[$match[1]] = preg_match('/^"(.*)"$|^\'(.*)\'$/', $value, $quoted) ? ($quoted[1] !== '' ? $quoted[1] : ($quoted[2] ?? '')) : $value;
            }
        }

        $blocks[] = [$section, $current];

        foreach ($blocks as [$name, $values]) {
            if ($name === 'mods') {
                $info['ids'][] = $values['modId'] ?? null;
                $info['name'] ??= $values['displayName'] ?? null;
                $info['version'] ??= $values['version'] ?? null;
            } elseif ($name !== null && str_starts_with($name, 'dependencies.')) {
                $required = isset($values['type'])
                    ? strtolower($values['type']) === 'required'
                    : strtolower($values['mandatory'] ?? 'false') === 'true';

                if ($required && strtoupper($values['side'] ?? 'BOTH') !== 'CLIENT') {
                    $info['requires'][] = $values['modId'] ?? null;
                }
            }
        }

        return $info;
    }

    /**
     * @return array{name: ?string, version: ?string, loader: string, ids: list<string>, requires: list<string>}
     */
    private static function fromPluginYaml(string $yaml, string $loader): array
    {
        $info = ['name' => null, 'version' => null, 'loader' => $loader, 'ids' => [], 'requires' => []];

        try {
            $data = Yaml::parse($yaml);
        } catch (Throwable) {
            return $info;
        }

        if (!is_array($data)) {
            return $info;
        }

        $info['name'] = self::text($data['name'] ?? null);
        $info['version'] = self::text($data['version'] ?? null);
        $info['ids'] = array_merge([self::text($data['name'] ?? null)], self::strings($data['provides'] ?? []));
        $info['requires'] = self::strings($data['depend'] ?? []);

        // paper-plugin.yml: dependencies.server.<name>.required
        foreach ((array) ($data['dependencies']['server'] ?? []) as $name => $options) {
            if (!is_array($options) || ($options['required'] ?? true)) {
                $info['requires'][] = (string) $name;
            }
        }

        return $info;
    }

    private static function manifestVersion(?string $manifest): ?string
    {
        if ($manifest !== null && preg_match('/^Implementation-Version:\s*(.+)$/mi', $manifest, $match)) {
            return trim($match[1]);
        }

        return null;
    }

    /**
     * @return array<mixed>|null
     */
    private static function json(?string $text): ?array
    {
        if ($text === null) {
            return null;
        }

        // Some mods ship a BOM, raw newlines inside strings or comments.
        $text = preg_replace('/^\xEF\xBB\xBF/', '', $text);
        $decoded = json_decode($text, true) ?? json_decode(preg_replace('/[\r\n\t]+/', ' ', $text), true);

        return is_array($decoded) ? $decoded : null;
    }

    private static function text(mixed $value): ?string
    {
        if (!is_scalar($value)) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : mb_substr($value, 0, 120);
    }

    /**
     * @return list<string>
     */
    private static function strings(mixed $values): array
    {
        if (is_string($values)) {
            $values = [$values];
        }

        return is_array($values) ? array_values(array_filter(array_map(self::text(...), $values))) : [];
    }

    /**
     * @param  array{name: ?string, version: ?string, loader: ?string, ids: list<?string>, requires: list<?string>}  $info
     * @return array{name: ?string, version: ?string, loader: ?string, ids: list<string>, requires: list<string>}
     */
    private static function clean(array $info): array
    {
        $info['ids'] = array_values(array_unique(array_filter($info['ids'])));
        $info['requires'] = array_values(array_unique(array_filter(
            $info['requires'],
            fn (?string $id) => $id !== null && !in_array(strtolower($id), self::BUILT_IN, true) && !str_starts_with(strtolower($id), 'java'),
        )));

        return $info;
    }
}
