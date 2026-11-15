<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courts', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        DB::table('courts')->insert(['name' => 'কোর্ট ১', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);

        Schema::create('tournaments', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->string('format', 30);                 // knockout|league|group_knockout
            $table->string('status', 20)->default('draft')->index(); // draft|registration|ongoing|completed|cancelled
            $table->timestamp('registration_starts_at')->nullable();
            $table->timestamp('registration_ends_at')->nullable();
            $table->decimal('entry_fee', 12, 2)->default(0); // per player
            $table->string('fee_mode', 10)->default('wallet'); // wallet|cash|free
            $table->unsignedSmallInteger('max_teams')->nullable();
            $table->unsignedTinyInteger('groups_count')->default(2);
            $table->unsignedTinyInteger('advance_per_group')->default(2);
            $table->json('rules_snapshot');
            $table->text('rules_text')->nullable();
            $table->unsignedBigInteger('champion_team_id')->nullable();
            $table->unsignedBigInteger('runner_up_team_id')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
        });

        Schema::create('tournament_teams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tournament_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->foreignId('captain_id')->constrained('users');
            $table->foreignId('partner_id')->constrained('users');
            $table->string('status', 20)->default('pending'); // pending|confirmed|withdrawn|rejected
            $table->string('group_label', 5)->nullable();
            $table->unsignedSmallInteger('seed')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('matches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('court_id')->constrained();
            $table->foreignId('tournament_id')->nullable()->constrained()->nullOnDelete();
            $table->string('stage', 20)->nullable();       // group|league|r32|r16|qf|sf|final
            $table->unsignedSmallInteger('round_no')->nullable();
            $table->unsignedSmallInteger('bracket_pos')->nullable();
            $table->string('group_label', 5)->nullable();
            $table->unsignedBigInteger('team1_id')->nullable(); // tournament_teams
            $table->unsignedBigInteger('team2_id')->nullable();
            $table->unsignedBigInteger('next_match_id')->nullable();
            $table->unsignedTinyInteger('next_slot')->nullable();
            $table->string('status', 20)->index();
            $table->decimal('fee_snapshot', 12, 2)->default(0);
            $table->json('rules_snapshot');
            $table->json('team_proposal')->nullable();     // matchmaking suggestion
            $table->unsignedTinyInteger('winner_team')->nullable();
            // Equals court_id only while in progress: unique index = one live match per court.
            $table->unsignedBigInteger('live_lock')->nullable()->unique();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('started_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('ended_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('ready_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable()->index();
            $table->string('end_reason', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('match_players', function (Blueprint $table) {
            $table->id();
            $table->foreignId('match_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained();
            $table->unsignedTinyInteger('team')->nullable();  // 1|2
            $table->string('status', 20)->default('active');  // active|no_show|withdrawn
            $table->decimal('fee_amount', 12, 2)->default(0);
            $table->foreignId('free_play_grant_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('wallet_transaction_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('points')->default(0); // cache of credited points
            $table->timestamps();
            $table->unique(['match_id', 'user_id']);
        });

        Schema::create('queue_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20)->index();          // waiting|assigned|done|left|removed
            // Equals user_id while waiting/assigned: unique index = one active entry per member.
            $table->unsignedBigInteger('active_lock')->nullable()->unique();
            $table->timestamp('queued_at');
            $table->date('session_date')->index();
            $table->foreignId('match_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('added_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('close_reason', 300)->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('match_games', function (Blueprint $table) {
            $table->id();
            $table->foreignId('match_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('game_no');
            $table->unsignedSmallInteger('team1_score')->default(0);
            $table->unsignedSmallInteger('team2_score')->default(0);
            $table->unsignedTinyInteger('winner_team')->nullable();
            $table->timestamps();
            $table->unique(['match_id', 'game_no']);
        });

        // Append-only score stream. Undo/correction add reversing rows.
        Schema::create('score_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('match_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('sequence');
            $table->string('type', 12);                    // point|reversal
            $table->unsignedTinyInteger('game_no')->nullable();
            $table->unsignedTinyInteger('team')->nullable();
            $table->foreignId('credited_player_id')->nullable()->constrained('users');
            $table->unsignedBigInteger('reverses_event_id')->nullable()->unique();
            $table->boolean('is_correction')->default(false);
            $table->string('reason', 300)->nullable();
            $table->string('idempotency_key', 80)->unique();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['match_id', 'sequence']);
        });

        Schema::create('player_match_stats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('match_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained();
            $table->unsignedTinyInteger('team');
            $table->unsignedSmallInteger('points');
            $table->unsignedSmallInteger('total_points');
            $table->decimal('match_rating', 12, 6);
            $table->boolean('won');
            $table->boolean('is_tournament')->default(false);
            $table->timestamp('played_at')->index();
            $table->timestamps();
            $table->unique(['match_id', 'user_id']);
        });

        Schema::create('player_ratings', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('matches')->default(0);
            $table->unsignedInteger('wins')->default(0);
            $table->unsignedInteger('losses')->default(0);
            $table->unsignedInteger('total_points')->default(0);
            $table->decimal('rating', 12, 6)->default(0);
            $table->decimal('highest_mr', 12, 6)->default(0);
            $table->unsignedSmallInteger('best_streak')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['player_ratings', 'player_match_stats', 'score_events', 'match_games', 'queue_entries', 'match_players', 'matches', 'tournament_teams', 'tournaments', 'courts'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
