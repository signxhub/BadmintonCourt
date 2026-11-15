<?php

use App\Support\Settings;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * New plan prices (1 month 499, 3 months 989, 6 months 1799) live in
 * config/chapde.php; drop any saved plan list so the new defaults show.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('system_settings')) {
            DB::table('system_settings')->where('key', 'site.plans')->delete();
        }
        app(Settings::class)->flush();
    }

    public function down(): void {}
};
