<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('matches', function (Blueprint $table) {
            // Per game: who served first and who received first: {"1": {"server": 5, "receiver": 9}}
            $table->json('serve_setup')->nullable()->after('team_proposal');
        });
    }

    public function down(): void
    {
        Schema::table('matches', fn (Blueprint $table) => $table->dropColumn('serve_setup'));
    }
};
