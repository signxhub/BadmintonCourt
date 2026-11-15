<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Used only on the licence server (your main install); harmless elsewhere. */
    public function up(): void
    {
        Schema::create('licenses', function (Blueprint $table) {
            $table->id();
            $table->string('club_name', 150);
            $table->string('contact_name', 120)->nullable();
            $table->string('contact_phone', 20)->nullable();
            $table->string('domain', 190)->nullable();
            $table->string('key', 64)->unique();
            $table->string('secret', 128);
            $table->decimal('monthly_fee', 12, 2)->default(0);
            $table->string('status', 15)->default('active'); // active|suspended
            $table->date('expires_at');
            $table->timestamp('last_seen_at')->nullable();
            $table->string('last_seen_ip', 45)->nullable();
            $table->string('note', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('license_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('license_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->unsignedSmallInteger('months')->default(1);
            $table->string('method', 20)->nullable();
            $table->string('reference', 120)->nullable();
            $table->string('note', 300)->nullable();
            $table->date('period_from');
            $table->date('period_to');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('license_payments');
        Schema::dropIfExists('licenses');
    }
};
