<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->decimal('quantity', 15, 3)->default(0);
            $table->decimal('min_stock', 15, 3)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamp('updated_at')->nullable();

            $table->unique(['branch_id', 'item_id']);
            $table->index('item_id');
        });

        Schema::create('opening_stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->decimal('quantity', 15, 3);
            $table->enum('source', ['manual', 'default']);
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('recorded_at')->nullable();
            $table->timestamps();

            $table->unique(['branch_id', 'item_id']);
        });

        Schema::create('stock_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->string('transaction_no', 40)->unique();
            $table->enum('type', ['in', 'out']);
            $table->dateTime('transacted_at');
            $table->dateTime('recorded_at');
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->string('counterparty_name', 100);
            $table->string('receiver_name', 100);
            $table->text('notes')->nullable();
            $table->enum('status', ['posted', 'void'])->default('posted');
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('voided_at')->nullable();
            $table->text('void_reason')->nullable();
            $table->timestamps();

            $table->index(['branch_id', 'transacted_at']);
            $table->index(['branch_id', 'type', 'status']);
        });

        Schema::create('stock_transaction_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_transaction_id')->constrained('stock_transactions')->restrictOnDelete();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->decimal('quantity', 15, 3);
            $table->string('unit_abbreviation', 10);
            $table->timestamps();

            $table->index('item_id');
        });

        Schema::create('stock_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->enum('kind', ['adjustment', 'opening_correction']);
            $table->decimal('system_quantity', 15, 3);
            $table->decimal('counted_quantity', 15, 3);
            $table->decimal('difference', 15, 3);
            $table->text('reason');
            $table->foreignId('adjusted_by')->constrained('users')->restrictOnDelete();
            $table->dateTime('adjusted_at');
            $table->timestamps();

            $table->index(['branch_id', 'item_id']);
            $table->index('adjusted_at');
            $table->index('kind');
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->enum('movement_type', ['opening', 'in', 'out', 'adjustment', 'opening_correction', 'void_reversal']);
            $table->decimal('quantity_change', 15, 3);
            $table->decimal('balance_before', 15, 3);
            $table->decimal('balance_after', 15, 3);
            $table->dateTime('occurred_at');
            $table->foreignId('stock_transaction_item_id')->nullable()->constrained('stock_transaction_items')->restrictOnDelete();
            $table->foreignId('stock_adjustment_id')->nullable()->constrained('stock_adjustments')->restrictOnDelete();
            $table->foreignId('opening_stock_id')->nullable()->constrained('opening_stocks')->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();

            $table->index(['branch_id', 'item_id', 'occurred_at']);
            $table->index(['branch_id', 'item_id', 'id']);
            $table->index('movement_type');
        });

        Schema::create('daily_stock_summaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->date('summary_date');
            $table->decimal('opening_qty', 15, 3);
            $table->enum('opening_source', ['default', 'initial', 'carried', 'manual']);
            $table->foreignId('opening_set_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('opening_set_reason')->nullable();
            $table->dateTime('opening_set_at')->nullable();
            $table->decimal('total_in', 15, 3)->default(0);
            $table->unsignedInteger('count_in')->default(0);
            $table->decimal('total_out', 15, 3)->default(0);
            $table->unsignedInteger('count_out')->default(0);
            $table->decimal('total_adjustment', 15, 3)->default(0);
            $table->unsignedInteger('count_adjustment')->default(0);
            $table->decimal('closing_qty', 15, 3);
            $table->timestamps();

            $table->unique(['branch_id', 'item_id', 'summary_date'], 'daily_summary_unique');
            $table->index(['branch_id', 'summary_date']);
        });

        Schema::create('transaction_sequences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->enum('type', ['in', 'out']);
            $table->date('sequence_date');
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();

            $table->unique(['branch_id', 'type', 'sequence_date']);
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->string('action', 50);
            $table->string('subject_type', 50)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('description', 255);
            $table->json('properties')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index('action');
            $table->index('created_at');
            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        foreach ([
            'activity_logs', 'transaction_sequences', 'daily_stock_summaries', 'stock_movements',
            'stock_adjustments', 'stock_transaction_items', 'stock_transactions', 'opening_stocks', 'stock_balances',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
