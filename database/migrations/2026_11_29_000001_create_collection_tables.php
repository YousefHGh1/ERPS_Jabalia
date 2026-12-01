<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('collection_charges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mokalaf_id')->constrained('mokalafs')->restrictOnDelete();
            $table->string('service_type', 40);
            $table->decimal('amount', 14, 2);
            $table->enum('kind', ['opening', 'invoice', 'adjustment']);
            $table->date('period_date');
            $table->string('description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['mokalaf_id', 'service_type', 'period_date'], 'collection_charges_balance_idx');
        });

        Schema::create('collection_discount_rules', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('service_type', 40)->nullable();
            $table->enum('type', ['percent', 'fixed']);
            $table->decimal('value', 12, 2);
            $table->enum('applies_to', ['arrears', 'all'])->default('arrears');
            $table->decimal('min_amount', 14, 2)->default(0);
            $table->boolean('requires_full_payment')->default(false);
            $table->date('valid_from')->nullable();
            $table->date('valid_to')->nullable();
            $table->boolean('is_active')->default(false)->index();
            $table->boolean('requires_approval')->default(false);
            $table->decimal('max_percent', 5, 2)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['service_type', 'is_active', 'valid_from', 'valid_to'], 'collection_discount_lookup_idx');
        });

        Schema::create('collection_payments', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_no')->unique();
            $table->foreignId('mokalaf_id')->constrained('mokalafs')->restrictOnDelete();
            $table->dateTime('paid_at');
            $table->decimal('total', 14, 2);
            $table->decimal('discount_total', 14, 2)->default(0);
            $table->enum('method', ['cash', 'cheque', 'bank'])->default('cash');
            $table->string('reference')->nullable();
            $table->text('notes')->nullable();
            $table->enum('status', ['posted', 'pending_approval', 'cancelled'])->default('posted')->index();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('approved_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('cancel_reason')->nullable();
            $table->timestamps();
            $table->index(['mokalaf_id', 'status', 'paid_at'], 'collection_payments_report_idx');
        });

        Schema::create('collection_payment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained('collection_payments')->cascadeOnDelete();
            $table->string('service_type', 40);
            $table->decimal('amount', 14, 2)->default(0);
            $table->decimal('discount', 14, 2)->default(0);
            $table->foreignId('discount_rule_id')->nullable()->constrained('collection_discount_rules')->nullOnDelete();
            $table->string('discount_reason')->nullable();
            $table->timestamps();
            $table->index(['service_type', 'payment_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('collection_payment_items');
        Schema::dropIfExists('collection_payments');
        Schema::dropIfExists('collection_discount_rules');
        Schema::dropIfExists('collection_charges');
    }
};
