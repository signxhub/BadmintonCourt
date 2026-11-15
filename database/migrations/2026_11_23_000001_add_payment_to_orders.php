<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Orders are paid up front (no trial): the buyer sends the plan price and
        // enters the transaction; the developer verifies it before making the club.
        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('amount', 12, 2)->nullable()->after('plan');
            $table->unsignedSmallInteger('months')->nullable()->after('amount');
            $table->string('method', 20)->nullable()->after('months');
            $table->string('trx_id', 60)->nullable()->after('method');
            $table->string('sender', 20)->nullable()->after('trx_id');
            $table->timestamp('verified_at')->nullable()->after('status');
            $table->unique(['method', 'trx_id']);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['method', 'trx_id']);
            $table->dropColumn(['amount', 'months', 'method', 'trx_id', 'sender', 'verified_at']);
        });
    }
};
