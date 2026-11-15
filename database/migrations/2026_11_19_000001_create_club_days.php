<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A playing day, opened and closed by staff (it can run past midnight).
        Schema::create('club_days', function (Blueprint $table) {
            $table->id();
            $table->timestamp('started_at');
            $table->timestamp('ended_at')->nullable();
            $table->foreignId('started_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('ended_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedTinyInteger('open_lock')->nullable()->unique(); // 1 while open → only one open day
            $table->timestamps();
        });

        // Daily fee: pay once for the day, then every match that day is free.
        Schema::create('day_passes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('club_day_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->foreignId('wallet_transaction_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['club_day_id', 'user_id']);
        });

        Schema::table('match_players', function (Blueprint $table) {
            $table->foreignId('day_pass_id')->nullable()->after('free_play_grant_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('match_players', fn (Blueprint $table) => $table->dropConstrainedForeignId('day_pass_id'));
        Schema::dropIfExists('day_passes');
        Schema::dropIfExists('club_days');
    }
};
