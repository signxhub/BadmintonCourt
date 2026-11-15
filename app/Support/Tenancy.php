<?php

namespace App\Support;

use Closure;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\PermissionRegistrar;

/**
 * Rented clubs live inside this one app, each under its own folder-like URL:
 *
 *   badminton.icardbangladesh.com/            → the main site (HQ: marketing, orders, developer panel)
 *   badminton.icardbangladesh.com/chaapde/    → club "chaapde" (the original install's data, unprefixed tables)
 *   badminton.icardbangladesh.com/clubone/    → club "clubone"
 *
 * Each club gets its own copy of every table (same database, table prefix
 * `c{licence id}_`), its own sessions, cache, uploads and live feed. Logins are
 * separate: one person in two clubs has two independent accounts.
 *
 * The list of clubs is a small PHP file (storage/app/tenants.php) so a request
 * can be routed to its club before Laravel boots.
 */
final class Tenancy
{
    private static ?string $current = null;

    private static ?string $basePath = null;

    public static function registryPath(?string $base = null): string
    {
        $base ??= self::basePath();
        $custom = getenv('CHAPDE_TENANTS_FILE') ?: ($_SERVER['CHAPDE_TENANTS_FILE'] ?? $_ENV['CHAPDE_TENANTS_FILE'] ?? null);

        return $custom ? (str_starts_with($custom, '/') ? $custom : $base.'/'.$custom) : $base.'/storage/app/tenants.php';
    }

    /** Server variables that make the app see itself mounted at /{slug}. */
    public static function mountServer(array $server, string $slug, string $base): array
    {
        $server['SCRIPT_NAME'] = $server['PHP_SELF'] = '/'.$slug;
        $server['SCRIPT_FILENAME'] = dirname($server['SCRIPT_FILENAME'] ?? $base.'/public/index.php').'/'.$slug;

        return $server;
    }

    /** The club a request URL belongs to: its first path segment, if that is a club. */
    public static function slugFromUri(string $uri, array $tenants): ?string
    {
        $first = explode('/', ltrim((string) parse_url($uri, PHP_URL_PATH), '/'))[0] ?? '';

        return $first !== '' && isset($tenants[$first]) ? $first : null;
    }

    private static function basePath(): string
    {
        return self::$basePath ??= function_exists('base_path') && app()->bound('path.base') ? base_path() : dirname(__DIR__, 2);
    }

    /** @return array<string, int|array{id:int, prefix?:string, legacy?:bool}> slug => licence id (or entry) */
    public static function all(?string $base = null): array
    {
        $file = self::registryPath($base);

        return is_file($file) ? (array) (require $file) : [];
    }

    /** @return array{id:int, prefix:?string, legacy:bool}|null */
    public static function entry(?string $slug): ?array
    {
        $e = $slug ? (self::all()[$slug] ?? null) : null;
        if ($e === null) {
            return null;
        }
        $e = is_array($e) ? $e : ['id' => (int) $e];

        return ['id' => (int) $e['id'], 'prefix' => $e['prefix'] ?? null, 'legacy' => (bool) ($e['legacy'] ?? false)];
    }

    public static function id(?string $slug): ?int
    {
        return self::entry($slug)['id'] ?? null;
    }

    /** HQ mode: the site root is the marketing site + developer panel, not a club. */
    public static function hq(): bool
    {
        return (bool) config('chapde.hq');
    }

    /** Table prefix of the main site (HQ) itself, e.g. "hq_". */
    public static function landlordPrefix(): string
    {
        return (string) config('chapde.landlord_prefix', '');
    }

    /** Run a query against the main site's (HQ) tables from inside a club. */
    public static function landlord(Closure $callback): mixed
    {
        $db = DB::connection();
        $before = $db->getTablePrefix();
        $db->setTablePrefix(self::landlordPrefix());
        try {
            return $callback($db);
        } finally {
            $db->setTablePrefix($before);
        }
    }

    public static function current(): ?string
    {
        return self::$current;
    }

    /** Table prefix of a club: short and id-based (c12_) so index names stay under MySQL's 64 characters. */
    public static function prefix(?string $slug = null): string
    {
        $slug ??= self::$current;
        if (! $slug) {
            return self::landlordPrefix();
        }
        $e = self::entry($slug);
        if (! $e) {
            return '';
        }

        return $e['prefix'] ?? 'c'.$e['id'].'_';
    }

    /**
     * Runs before Laravel boots (bootstrap/app.php). A request for /clubone/...
     * becomes a request to the app mounted at /clubone; a console command picks
     * its club from the CHAPDE_TENANT environment variable.
     */
    public static function detect(string $base): void
    {
        self::$basePath = $base;
        $tenants = self::all($base);
        $slug = getenv('CHAPDE_TENANT') ?: ($_SERVER['CHAPDE_TENANT'] ?? null) ?: null;

        if (! $slug && PHP_SAPI !== 'cli' && isset($_SERVER['REQUEST_URI'])) {
            if ($first = self::slugFromUri($_SERVER['REQUEST_URI'], $tenants)) {
                $slug = $first;
                // Laravel then sees "/clubone" as its base path: routes match the rest
                // of the URL and every generated link keeps the folder. The script is
                // declared as "/clubone" itself so that the bare "/clubone" (the web
                // server and Laravel's route matching both strip trailing slashes)
                // still resolves to the club's home page.
                $_SERVER = self::mountServer($_SERVER, $slug, $base);
            }
        }

        self::$current = $slug && isset($tenants[$slug]) ? $slug : null;
        if ($slug && ! self::$current && PHP_SAPI === 'cli') {
            fwrite(STDERR, "Unknown club: {$slug}\n");
            exit(1);
        }
    }

    /** Point every per-club resource at the current club (after config has loaded). */
    public static function apply(Application $app): void
    {
        $slug = self::$current;
        $config = $app['config'];
        $default = $config->get('database.default');
        if (! $slug) {
            // HQ keeps its own tables (e.g. hq_users) apart from the original club's.
            if ($p = (string) $config->get('chapde.landlord_prefix')) {
                $config->set(["database.connections.{$default}.prefix" => $p, "database.connections.{$default}.prefix_indexes" => true]);
            }

            return;
        }
        $root = rtrim((string) $config->get('app.url'), '/');
        $legacy = self::entry($slug)['legacy'] ?? false;

        $config->set([
            'chapde.tenant' => $slug,
            "database.connections.{$default}.prefix" => self::prefix($slug),
            "database.connections.{$default}.prefix_indexes" => true,
            'app.url' => $root.'/'.$slug,
            'app.asset_url' => $root,                       // build files, icons, fonts are shared at the site root
            'cache.prefix' => $config->get('cache.prefix').'t-'.$slug.'-',
            'session.cookie' => 'chapde_t_'.$slug.'_session',
            'session.path' => '/'.$slug,
            'session.files' => $app->storagePath('framework/sessions/t/'.$slug),
        ]);
        // Demo club: requests are rolled back (DemoLock), so sessions and cache need
        // their own connection to survive.
        if ($slug === $config->get('chapde.demo_club')) {
            // (SQLite locks the whole file during a transaction: use files there.)
            $sqlite = $config->get("database.connections.{$default}.driver") === 'sqlite';
            $config->set($sqlite ? ['session.driver' => 'file', 'cache.default' => 'file'] : [
                'database.connections.demo_aux' => $config->get("database.connections.{$default}"),
                'session.connection' => 'demo_aux',
                'cache.stores.database.connection' => 'demo_aux',
                'cache.stores.database.lock_connection' => 'demo_aux',
            ]);
        }
        // The original install moved into a folder keeps its files where they always were.
        if (! $legacy) {
            $config->set([
                'filesystems.disks.public.root' => $app->storagePath('app/public/t/'.$slug),
                'filesystems.disks.public.url' => $root.'/storage/t/'.$slug,
                'filesystems.disks.local.root' => $app->storagePath('app/private/t/'.$slug),
                'chapde.feed_dir' => $app->publicPath('feed/t/'.$slug),
                'chapde.feed_url' => $root.'/feed/t/'.$slug,
            ]);
        } else {
            $config->set(['chapde.feed_url' => $root.'/feed']);
        }
        foreach (['framework/sessions/t/'.$slug, 'app/public/t/'.$slug, 'app/private/t/'.$slug] as $dir) {
            @mkdir($app->storagePath($dir), 0775, true);
        }
    }

    /**
     * Run code as a club from inside another request (the developer panel creates
     * clubs this way): table prefix, cache, settings and permissions all switch,
     * and are restored afterwards.
     */
    public static function run(string $slug, Closure $callback): mixed
    {
        $app = app();
        $db = DB::connection();
        $before = [self::$current, $db->getTablePrefix(), $app['config']->get('cache.prefix')];
        $baseCache = $before[0] ? substr($before[2], 0, -strlen('t-'.$before[0].'-')) : $before[2];

        $switch = function (?string $to, string $prefix, string $cachePrefix) use ($app, $db) {
            self::$current = $to;
            $db->setTablePrefix($prefix);
            $app['config']->set('cache.prefix', $cachePrefix);
            $app['cache']->forgetDriver();
            $app->forgetInstance(Settings::class);
            $app->singleton(Settings::class);
            $perm = $app->make(PermissionRegistrar::class);
            $perm->initializeCache();               // re-bind to the club's cache prefix
            $perm->clearPermissionsCollection();
        };

        $switch($slug, self::prefix($slug), $baseCache.'t-'.$slug.'-');
        try {
            return $callback();
        } finally {
            $switch($before[0], $before[1], $before[2]);
        }
    }

    /** @param  array<string, int|array>  $tenants */
    public static function write(array $tenants): void
    {
        ksort($tenants);
        $file = self::registryPath();
        @mkdir(dirname($file), 0775, true);
        $tmp = $file.'.'.getmypid().'.tmp';
        file_put_contents($tmp, "<?php\n\n// Clubs hosted in folders (slug => licence id). Written by the developer panel.\nreturn ".var_export($tenants, true).";\n");
        rename($tmp, $file);
        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate($file, true);
        }
    }

    /** Folder names a club may not take: anything the main site already uses. */
    public static function reserved(): array
    {
        $names = ['admin', 'api', 'app', 'build', 'feed', 'storage', 'vendor', 'livewire', 'up', 'www', 'mail', 'cpanel', 'webmail', 'icons', 'fonts', 'brand', 'img', 'images', 'assets', 'static', 'cgi-bin', 't'];
        foreach (Route::getRoutes() as $route) {
            $first = explode('/', ltrim($route->uri(), '/'))[0] ?? '';
            if ($first !== '' && ! str_contains($first, '{')) {
                $names[] = strtolower($first);
            }
        }
        foreach (@scandir(public_path()) ?: [] as $entry) {
            $names[] = strtolower(pathinfo($entry, PATHINFO_FILENAME));
            $names[] = strtolower($entry);
        }

        return array_values(array_unique($names));
    }

    public static function validSlug(string $slug): bool
    {
        return (bool) preg_match('/^[a-z][a-z0-9-]{2,29}$/', $slug) && ! str_ends_with($slug, '-') && ! in_array($slug, self::reserved(), true);
    }
}
