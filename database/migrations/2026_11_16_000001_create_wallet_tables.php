<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wallets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            // Cached balance; always equals the sum of the ledger (see chapde:reconcile).
            $table->decimal('balance', 12, 2)->default(0);
            $table->timestamps();
        });

        // Immutable ledger: rows are never updated or deleted.
        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wallet_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('type', 30)->index();        // deposit|match_fee|refund|adjustment|tournament_fee
            $table->string('direction', 6);              // credit|debit
            $table->decimal('amount', 12, 2);            // always positive
            $table->decimal('balance_after', 12, 2);
            $table->string('method', 20)->nullable();    // cash|bkash|nagad|bank|wallet|system
            $table->string('reference', 120)->nullable();
            $table->string('idempotency_key', 120)->unique();
            $table->nullableMorphs('source');
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('note', 500)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });

        Schema::create('topup_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('method', 20);
            $table->string('trx_id', 60)->nullable();
            $table->string('sender_number', 20)->nullable();
            $table->string('receipt_path')->nullable();
            $table->string('status', 20)->default('pending')->index(); // pending|approved|rejected
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('review_note', 500)->nullable();
            $table->foreignId('wallet_transaction_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->unique(['method', 'trx_id']);
        });

        Schema::create('free_play_grants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('match_id')->nullable()->index(); // null = next match the member plays
            $table->string('reason', 500);
            $table->foreignId('granted_by')->constrained('users');
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('used_at')->nullable();
            $table->unsignedBigInteger('used_match_id')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });

        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('destination', 20);            // wallet|external
            $table->unsignedBigInteger('financial_account_id')->nullable(); // for external payouts
            $table->string('reference', 120)->nullable();
            $table->string('reason', 500);
            $table->unsignedBigInteger('match_id')->nullable()->index();
            $table->string('idempotency_key', 120)->unique();
            $table->foreignId('approved_by')->constrained('users');
            $table->foreignId('wallet_transaction_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refunds');
        Schema::dropIfExists('free_play_grants');
        Schema::dropIfExists('topup_requests');
        Schema::dropIfExists('wallet_transactions');
        Schema::dropIfExists('wallets');
    }
};
