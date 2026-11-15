<?php

use App\Domain\Demo\DemoClub;
use App\Domain\Licensing\HqSplit;
use App\Domain\Licensing\LicenseClient;
use App\Enums\UserStatus;
use App\Models\User;
use App\Rules\SecurePin;
use App\Support\Demo;
use App\Support\Phone;
use App\Support\Tenancy;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Validator;
use Minishlink\WebPush\VAPID;
use Symfony\Component\Process\Process;

Artisan::command('chapde:create-admin {phone} {name}', function (string $phone, string $name) {
    $phone = Phone::normalize($phone);
    if (! Phone::isValid($phone)) {
        return $this->error('Invalid Bangladeshi mobile number.');
    }

    $pin = $this->secret('6-digit PIN');
    $v = Validator::make(['pin' => $pin], ['pin' => [new SecurePin($phone, true)]]);
    if ($v->fails()) {
        return $this->error($v->errors()->first('pin'));
    }

    $user = User::query()->firstOrNew(['phone' => $phone]);
    $user->forceFill([
        'name' => $name, 'password' => $pin, 'pin_length' => 6,
        'status' => UserStatus::Active, 'approved_at' => now(), 'must_change_pin' => false,
    ])->save();
    $user->syncRoles([User::ROLE_ADMIN]);

    $this->info("Admin ready: {$user->name} ({$user->phone})");
})->purpose('Create or promote an Admin account');

Artisan::command('chapde:make-developer {phone}', function (string $phone) {
    $user = User::query()->where('phone', Phone::normalize($phone))->first();
    if (! $user || ! $user->isAdmin()) {
        return $this->error('Create this person as an admin first (chapde:create-admin).');
    }
    $user->assignRole('developer');
    $this->info("{$user->name} can now open /developer");
})->purpose('Give an admin access to the /developer licence panel');

Artisan::command('chapde:vapid', function () {
    $keys = VAPID::createVapidKeys();
    $this->line('VAPID_PUBLIC_KEY='.$keys['publicKey']);
    $this->line('VAPID_PRIVATE_KEY='.$keys['privateKey']);
})->purpose('Generate Web Push (VAPID) keys for .env');

Artisan::command('chapde:backup', function () {
    $cfg = config('database.connections.'.config('database.default'));
    if (($cfg['driver'] ?? '') !== 'mysql') {
        return $this->warn('Backup only runs on MySQL.');
    }

    $dir = storage_path('app/backups');
    @mkdir($dir, 0750, true);
    $file = $dir.'/db-'.now()->format('Y-m-d_His').'.sql.gz';

    // Credentials go through a temp option file, never the process list.
    $cnf = tempnam(sys_get_temp_dir(), 'my');
    file_put_contents($cnf, "[client]\nuser=\"{$cfg['username']}\"\npassword=\"{$cfg['password']}\"\nhost=\"{$cfg['host']}\"\n");
    chmod($cnf, 0600);
    $cmd = sprintf('mysqldump --defaults-extra-file=%s --single-transaction --routines --no-tablespaces %s | gzip > %s',
        escapeshellarg($cnf), escapeshellarg($cfg['database']), escapeshellarg($file));
    exec($cmd, $out, $code);
    unlink($cnf);

    if ($code !== 0 || ! is_file($file) || filesize($file) < 100) {
        @unlink($file);

        return $this->error('Backup failed');
    }

    // Keep the latest 14 backups.
    collect(glob($dir.'/db-*.sql.gz'))->sort()->reverse()->slice(14)->each(fn ($f) => unlink($f));
    $this->info('Backup saved: '.basename($file));
})->purpose('Daily gzipped MySQL backup (keeps 14)');

Schedule::command('queue:work --stop-when-empty --max-time=55 --tries=3')->everyMinute()->withoutOverlapping();
// The main install backs up the whole database (every club's tables included).
if (! Tenancy::current()) {
    Schedule::command('chapde:backup')->dailyAt('03:30');
    Schedule::call(fn () => app(LicenseClient::class)->refresh())->hourly()->name('license-refresh');
}

Artisan::command('chapde:demo', function () {
    // Inside the demo club: add whatever is missing. Elsewhere: hop into it.
    if (Demo::active()) {
        $this->info(app(DemoClub::class)->ensure());

        return 0;
    }
    $slug = (string) config('chapde.demo_club');
    if (! Tenancy::entry($slug)) {
        $this->line("no demo club ({$slug}) – skipped");

        return 0;
    }
    $p = new Process([PHP_BINARY, base_path('artisan'), 'chapde:demo'], base_path(), ['CHAPDE_TENANT' => $slug], null, 600);
    $p->run(fn ($type, $out) => $this->getOutput()->write($out));

    return $p->isSuccessful() ? 0 : 1;
})->purpose('Fill the public demo club and keep a match playing (idempotent)');

// The demo club always has a match on court.
if (Demo::active()) {
    Schedule::command('chapde:demo')->hourly();
}

Artisan::command('chapde:hq-split', function () {
    $this->info(app(HqSplit::class)->run());
})->purpose('HQ mode: serve the original install as a club folder (idempotent)');

Artisan::command('chapde:clubs', function () {
    foreach (array_keys(Tenancy::all()) as $slug) {
        $this->line($slug);
    }
})->purpose('List the clubs hosted in folders (one slug per line)');

Artisan::command('chapde:clubs-run {cmd*}', function (array $cmd) {
    // Runs an artisan command once per club, each in its own process (clean boot,
    // the club's own tables, cache and files), e.g. `chapde:clubs-run -- migrate --force`.
    $failed = 0;
    foreach (array_keys(Tenancy::all()) as $slug) {
        $p = new Process([PHP_BINARY, base_path('artisan'), ...$cmd], base_path(), ['CHAPDE_TENANT' => $slug], null, 600);
        $p->run(fn ($type, $out) => $this->getOutput()->write($out));
        if (! $p->isSuccessful()) {
            $failed++;
            $this->error("[{$slug}] failed");
        }
    }

    return $failed ? 1 : 0;
})->purpose('Run an artisan command for every club (e.g. migrate --force, schedule:run)');
