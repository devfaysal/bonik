<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->timestamps();
        });
        Schema::create('purchases', function (Blueprint $t) {
            $t->id();
            $t->foreignId('supplier_id')->constrained();
            $t->string('reference', 100);
            $t->string('bill_number', 100)->nullable();
            $t->timestamp('billed_at')->nullable();
            $t->foreignId('billed_by')->nullable()->constrained('users');
            $t->char('currency', 3);
            $t->unsignedBigInteger('total_minor')->default(0);
            $t->unsignedBigInteger('paid_minor')->default(0);
            $t->uuid('submission_id')->unique();
            $t->foreignId('user_id')->constrained();
            $t->unique(['supplier_id', 'reference']);
            $t->unique(['supplier_id', 'bill_number']);
            $t->timestamps();
        });
        Schema::create('purchase_lines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('purchase_id')->constrained();
            $t->foreignId('product_id')->constrained();
            $t->foreignId('stock_movement_id')->unique()->constrained();
            $t->string('description');
            $t->unsignedInteger('quantity');
            $t->unsignedBigInteger('unit_cost_minor');
            $t->date('supplier_warranty_until')->nullable();
        });
        Schema::create('supplier_payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('purchase_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->uuid('submission_id')->unique();
            $t->unsignedBigInteger('amount_minor');
            $t->string('method', 30);
            $t->string('reference')->nullable();
            $t->timestamp('created_at');
        });
        Schema::create('serial_sales', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_serial_id')->constrained();
            $t->foreignId('invoice_line_id')->constrained();
            $t->unsignedBigInteger('cost_minor')->nullable();
            $t->date('warranty_until')->nullable();
            $t->timestamp('returned_at')->nullable();
            $t->timestamp('created_at');
        });
        Schema::create('sale_returns', function (Blueprint $t) {
            $t->id();
            $t->foreignId('invoice_id')->constrained();
            $t->foreignId('invoice_line_id')->constrained();
            $t->foreignId('serial_sale_id')->nullable()->unique()->constrained();
            $t->foreignId('replacement_serial_id')->nullable()->constrained('product_serials');
            $t->foreignId('legacy_serial_id')->nullable()->constrained('product_serials');
            $t->foreignId('user_id')->constrained();
            $t->uuid('submission_id')->unique();
            $t->string('kind', 20);
            $t->string('condition', 20);
            $t->unsignedInteger('quantity');
            $t->string('reason');
            $t->unsignedBigInteger('credit_minor');
            $t->unsignedBigInteger('refund_minor');
            $t->string('refund_method', 30)->nullable();
            $t->bigInteger('cost_reversal_minor')->nullable();
            $t->timestamp('released_at')->nullable();
            $t->timestamps();
        });
        Schema::create('warranty_claims', function (Blueprint $t) {
            $t->id();
            $t->foreignId('serial_sale_id')->constrained();
            $t->uuid('submission_id')->unique();
            $t->foreignId('user_id')->constrained();
            $t->string('issue', 1000);
            $t->string('status', 40);
            $t->timestamps();
        });
        Schema::create('claim_updates', function (Blueprint $t) {
            $t->id();
            $t->foreignId('warranty_claim_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->uuid('submission_id')->unique();
            $t->string('status', 40);
            $t->string('note', 1000);
            $t->boolean('customer_contacted');
            $t->timestamp('created_at');
        });
        Schema::create('kits', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->json('lines');
            $t->timestamps();
        });
        Schema::create('quotations', function (Blueprint $t) {
            $t->id();
            $t->uuid('submission_id')->unique();
            $t->foreignId('user_id')->constrained();
            $t->foreignId('invoice_id')->nullable()->unique()->constrained();
            $t->string('customer');
            $t->string('customer_phone', 25)->nullable();
            $t->string('site')->nullable();
            $t->date('valid_until');
            $t->json('seller_details');
            $t->foreignId('accepted_by')->nullable()->constrained('users');
            $t->char('currency', 3);
            $t->json('lines');
            $t->unsignedBigInteger('total_minor');
            $t->timestamp('accepted_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['quotations', 'kits', 'claim_updates', 'warranty_claims', 'sale_returns', 'serial_sales', 'supplier_payments', 'purchase_lines', 'purchases', 'suppliers'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
