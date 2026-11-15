<?php

use App\Support\Settings;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Demo club login shown on the product site (defaults in config/chapde.php):
 * clear blank saved values so the defaults apply.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('system_settings')) {
            DB::table('system_settings')->whereIn('key', ['site.demo_phone', 'site.demo_pin'])
                ->where(fn ($q) => $q->whereNull('value')->orWhere('value', '')->orWhere('value', '""'))->delete();
        }
        app(Settings::class)->flush();
    }

    public function down(): void {}
};
