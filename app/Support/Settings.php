<?php

namespace App\Support;

use App\Models\SystemSetting;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Key/value system settings stored in `system_settings`, cached forever and
 * flushed on write. Defaults live in config/chapde.php.
 */
class Settings
{
    private const CACHE_KEY = 'chapde.settings';

    private ?array $loaded = null;

    public function all(): array
    {
        if ($this->loaded !== null) {
            return $this->loaded;
        }

        $stored = [];
        try {
            $read = function () {
                if (! Schema::hasTable('system_settings')) {
                    return [];
                }

                return SystemSetting::query()->pluck('value', 'key')->all();
            };
            // The demo club is refreshed from the command line while visitors browse
            // it; reading straight from the table keeps its name/logo never stale.
            $stored = Demo::active() ? $read() : Cache::rememberForever(self::CACHE_KEY, $read);
        } catch (Throwable) {
            // DB not reachable yet (fresh install) – fall back to defaults.
        }

        return $this->loaded = array_replace(config('chapde.defaults', []), $stored);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return Arr::get($this->all(), $key, $default);
    }

    public function set(string $key, mixed $value, ?int $userId = null): void
    {
        SystemSetting::query()->updateOrCreate(['key' => $key], ['value' => $value, 'updated_by' => $userId]);
        $this->flush();
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
        $this->loaded = null;
    }
}
