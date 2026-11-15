<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('licenses', function (Blueprint $table) {
            // Folder of a club hosted inside this app: badminton.icardbangladesh.com/{slug}/
            $table->string('slug', 30)->nullable()->unique()->after('domain');
        });
    }

    public function down(): void
    {
        Schema::table('licenses', fn (Blueprint $table) => $table->dropColumn('slug'));
    }
};
