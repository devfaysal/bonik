<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('sku', 64)->unique();
            $table->string('name');
            $barcode = $table->string('supplier_barcode', 64)->nullable()->unique();
            if (Schema::getConnection()->getDriverName() === 'mysql') {
                $barcode->charset('ascii')->collation('ascii_bin');
            }
            $table->unsignedBigInteger('price_minor');
            $table->unsignedBigInteger('unit_cost_minor')->nullable();
            $table->unsignedBigInteger('stock')->default(0);
            $table->unsignedInteger('reorder_level')->default(0);
            $table->boolean('tracks_serials')->default(false);
            $table->boolean('is_service')->default(false);
            $table->unsignedSmallInteger('warranty_months')->default(0);
            $table->boolean('inventory_cost_tracked')->default(false);
            $table->unsignedBigInteger('inventory_cost_minor')->nullable();
            $table->timestamps();
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->uuid('submission_id')->unique();
            $table->string('customer');
            $table->string('customer_phone', 25)->nullable()->index();
            $table->string('seller');
            $table->unsignedBigInteger('total_minor')->default(0);
            $table->unsignedBigInteger('credited_minor')->default(0);
            $table->unsignedBigInteger('refunded_minor')->default(0);
            $table->foreignId('user_id')->constrained();
            $table->timestamps();
            $table->index('created_at');
        });

        Schema::create('invoice_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained();
            $table->foreignId('product_id')->constrained();
            $table->string('description');
            $table->string('sku', 64);
            $table->unsignedBigInteger('unit_price_minor');
            $table->unsignedBigInteger('unit_cost_minor')->nullable();
            $table->unsignedBigInteger('cost_total_minor')->nullable();
            $table->unsignedInteger('quantity');
            $table->unique(['invoice_id', 'product_id']);
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained();
            $table->foreignId('invoice_id')->nullable()->constrained();
            $table->foreignId('user_id')->constrained();
            $table->uuid('submission_id')->nullable()->unique();
            $table->integer('quantity');
            $table->string('reason');
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained();
            $table->foreignId('user_id')->constrained();
            $table->uuid('submission_id')->unique();
            $table->unsignedBigInteger('amount_minor');
            $table->string('method', 30);
            $table->string('reference')->nullable();
            $table->timestamps();
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('invoice_lines');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('products');
    }
};
