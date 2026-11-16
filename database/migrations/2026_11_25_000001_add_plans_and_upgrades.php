<?php

use App\Support\Settings;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Plans a club is on (starter 7 days / 1 month / 3 months), upgrades during a
 * period (pay the price difference) and renewals.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('licenses') && ! Schema::hasColumn('licenses', 'plan')) {
            Schema::table('licenses', function (Blueprint $t) {
                $t->string('plan', 30)->nullable();
                $t->decimal('plan_price', 10, 2)->nullable();
                $t->date('period_from')->nullable();
            });
        }
        if (Schema::hasTable('license_payments') && ! Schema::hasColumn('license_payments', 'days')) {
            Schema::table('license_payments', fn (Blueprint $t) => $t->unsignedSmallInteger('days')->nullable());
        }
        if (Schema::hasTable('orders') && ! Schema::hasColumn('orders', 'kind')) {
            Schema::table('orders', function (Blueprint $t) {
                $t->string('kind', 12)->default('new');
                $t->string('from_plan', 30)->nullable();
                $t->unsignedSmallInteger('days')->nullable();
            });
        }
        // New plan list and prices come from config/chapde.php.
        if (Schema::hasTable('system_settings')) {
            DB::table('system_settings')->where('key', 'site.plans')->delete();
        }
        app(Settings::class)->flush();
    }

    public function down(): void {}
};
