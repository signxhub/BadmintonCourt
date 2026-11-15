<?php

namespace App\Support\Translation;

use App\Models\TextOverride;
use Illuminate\Contracts\Translation\Loader;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Wraps the file loader so that admin-edited texts (text_overrides table)
 * replace the defaults shipped in lang/{locale}/{group}.php.
 */
class OverridableLoader implements Loader
{
    public function __construct(private Loader $files) {}

    public static function cacheKey(string $locale, string $group): string
    {
        return "chapde.texts.$locale.$group";
    }

    public function load($locale, $group, $namespace = null)
    {
        $lines = $this->files->load($locale, $group, $namespace);

        if (($namespace !== null && $namespace !== '*') || $group === '*') {
            return $lines;
        }

        // Editable groups are flat, so keys (even ones containing dots) map 1:1.
        foreach ($this->overrides($locale, $group) as $key => $value) {
            $lines[$key] = $value;
        }

        return $lines;
    }

    private function overrides(string $locale, string $group): array
    {
        try {
            return Cache::rememberForever(self::cacheKey($locale, $group), function () use ($locale, $group) {
                if (! Schema::hasTable('text_overrides')) {
                    return [];
                }

                return TextOverride::query()
                    ->where('locale', $locale)->where('group', $group)
                    ->pluck('value', 'key')->all();
            });
        } catch (Throwable) {
            return [];
        }
    }

    public function addNamespace($namespace, $hint)
    {
        $this->files->addNamespace($namespace, $hint);
    }

    public function addJsonPath($path)
    {
        $this->files->addJsonPath($path);
    }

    public function namespaces()
    {
        return $this->files->namespaces();
    }
}
