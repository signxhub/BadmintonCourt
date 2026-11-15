<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Orders from the product site (HQ). Handled in the developer panel.
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('club_name', 150);
            $table->string('area', 190)->nullable();
            $table->string('contact_name', 120);
            $table->string('phone', 20);
            $table->string('email', 190)->nullable();
            $table->string('slug', 30)->nullable();           // preferred folder
            $table->string('plan', 40)->nullable();
            $table->string('message', 1000)->nullable();
            $table->string('status', 15)->default('new');     // new|contacted|converted|rejected
            $table->foreignId('license_id')->nullable()->constrained()->nullOnDelete();
            $table->string('ip', 45)->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
