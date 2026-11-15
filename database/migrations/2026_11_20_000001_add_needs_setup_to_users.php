<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Added by staff with just a phone number: on first login the person
            // gives their name and sets a PIN.
            $table->boolean('needs_setup')->default(false)->after('must_change_pin');
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('needs_setup'));
    }
};
