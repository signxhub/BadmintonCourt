<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/** Payment receipts were public files (anyone with the link could open them): move them to the private disk. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['topup_requests', 'finance_entries'] as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'receipt_path')) {
                continue;
            }
            DB::table($table)->whereNotNull('receipt_path')->orderBy('id')->pluck('receipt_path')->each(function ($path) {
                $public = Storage::disk('public');
                if ($public->exists($path) && ! Storage::disk('local')->exists($path)) {
                    Storage::disk('local')->put($path, $public->get($path));
                    $public->delete($path);
                }
            });
        }
    }

    public function down(): void {}
};
