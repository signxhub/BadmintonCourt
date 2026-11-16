<?php

use App\Support\Settings;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** The product itself is now called চাপদে (it was "CourtPilot"). */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('system_settings')) {
            return;
        }
        foreach (['site.name' => ['CourtPilot', 'চাপদে'], 'site.tagline' => ['Badminton Court Manager', 'ব্যাডমিন্টন কোর্ট ম্যানেজমেন্ট অ্যাপ']] as $key => [$old, $new]) {
            DB::table('system_settings')->where('key', $key)->where('value', json_encode($old))->update(['value' => json_encode($new, JSON_UNESCAPED_UNICODE)]);
        }
        app(Settings::class)->flush();
    }

    public function down(): void {}
};
