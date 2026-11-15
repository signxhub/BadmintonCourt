<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('financial_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('type', 10);          // cash|bank|mfs
            $table->string('method', 20)->nullable()->unique(); // cash|bkash|nagad|bank: where wallet top-ups land
            $table->string('details', 200)->nullable();
            $table->decimal('opening_balance', 12, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        $now = now();
        DB::table('financial_accounts')->insert([
            ['name' => 'ক্যাশ', 'type' => 'cash', 'method' => 'cash', 'created_at' => $now, 'updated_at' => $now, 'opening_balance' => 0, 'is_active' => true, 'details' => null],
            ['name' => 'বিকাশ', 'type' => 'mfs', 'method' => 'bkash', 'created_at' => $now, 'updated_at' => $now, 'opening_balance' => 0, 'is_active' => true, 'details' => null],
            ['name' => 'নগদ', 'type' => 'mfs', 'method' => 'nagad', 'created_at' => $now, 'updated_at' => $now, 'opening_balance' => 0, 'is_active' => true, 'details' => null],
            ['name' => 'ব্যাংক', 'type' => 'bank', 'method' => 'bank', 'created_at' => $now, 'updated_at' => $now, 'opening_balance' => 0, 'is_active' => true, 'details' => null],
        ]);

        Schema::create('finance_categories', function (Blueprint $table) {
            $table->id();
            $table->string('type', 10);          // income|expense
            $table->string('name', 80);
            $table->string('slug', 40)->nullable()->unique(); // system categories
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        $cats = [
            ['income', 'ডোনেশন', 'donation'], ['income', 'স্পনসরশিপ', 'sponsorship'], ['income', 'টুর্নামেন্ট এন্ট্রি ফি', 'tournament_fee'],
            ['income', 'বিনিয়োগ', 'investment'], ['income', 'অন্যান্য আয়', 'other_income'],
            ['expense', 'শাটলকক', 'shuttlecock'], ['expense', 'র‍্যাকেট', 'racket'], ['expense', 'নেট', 'net'], ['expense', 'বিদ্যুৎ', 'electricity'],
            ['expense', 'ভাড়া', 'rent'], ['expense', 'পরিষ্কার', 'cleaning'], ['expense', 'মেরামত', 'repair'], ['expense', 'অন্যান্য ব্যয়', 'other_expense'],
        ];
        foreach ($cats as [$type, $name, $slug]) {
            DB::table('finance_categories')->insert(['type' => $type, 'name' => $name, 'slug' => $slug, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now]);
        }

        Schema::create('funds', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('purpose', 300)->nullable();
            $table->decimal('target', 12, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->string('direction', 12);     // payable (club borrowed) | receivable (club lent)
            $table->string('party', 150);
            $table->decimal('principal', 12, 2);
            $table->date('opened_on');
            $table->string('note', 500)->nullable();
            $table->string('status', 10)->default('open'); // open|closed
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
        });

        // Every movement of club money. Never edited: corrections are reversal rows.
        Schema::create('finance_entries', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 20)->index();  // income|expense|wallet_topup|refund_payout|transfer|loan|fund
            $table->foreignId('financial_account_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('direction', 4)->nullable();  // in|out (null for fund allocations)
            $table->decimal('amount', 12, 2);
            $table->foreignId('category_id')->nullable()->constrained('finance_categories')->nullOnDelete();
            $table->foreignId('fund_id')->nullable()->constrained()->nullOnDelete();
            $table->string('fund_direction', 8)->nullable(); // allocate|release
            $table->foreignId('loan_id')->nullable()->constrained()->nullOnDelete();
            $table->string('party', 150)->nullable();
            $table->string('reference', 120)->nullable();
            $table->string('note', 500)->nullable();
            $table->string('receipt_path')->nullable();
            $table->date('entry_date')->index();
            $table->nullableMorphs('source');
            $table->unsignedBigInteger('reverses_id')->nullable()->unique();
            $table->string('idempotency_key', 120)->nullable()->unique();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('inventory_items', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('category', 40);      // racket|shuttlecock|net|light|extension|other
            $table->integer('quantity')->default(0);
            $table->unsignedInteger('low_stock_at')->default(0);
            $table->string('condition', 20)->default('good'); // new|good|fair|damaged
            $table->date('purchased_on')->nullable();
            $table->decimal('unit_cost', 12, 2)->nullable();
            $table->string('note', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('inventory_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_item_id')->constrained()->cascadeOnDelete();
            $table->string('type', 12);          // in|out|damaged|lost|adjust
            $table->integer('quantity');         // signed change
            $table->integer('quantity_after');
            $table->decimal('cost', 12, 2)->nullable();
            $table->string('note', 500)->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('maintenance_records', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->string('type', 20);          // closure|net|light|electricity|cleaning|damage|other
            $table->text('description')->nullable();
            $table->string('status', 15)->default('scheduled'); // scheduled|in_progress|done|cancelled
            $table->timestamp('scheduled_for')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->decimal('cost', 12, 2)->nullable();
            $table->unsignedBigInteger('finance_entry_id')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
        });

        Schema::create('notices', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->text('body');
            $table->boolean('is_pinned')->default(false);
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamp('expires_at')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('push_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('endpoint', 500)->unique();
            $table->string('public_key', 200);
            $table->string('auth_token', 100);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['push_subscriptions', 'notifications', 'notices', 'maintenance_records', 'inventory_movements', 'inventory_items', 'finance_entries', 'loans', 'funds', 'finance_categories', 'financial_accounts'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
