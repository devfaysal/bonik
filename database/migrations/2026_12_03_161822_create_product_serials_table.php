<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_serials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained();
            $number = $table->string('number', 100);
            if (in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
                $number->charset('ascii')->collation('ascii_bin');
            }
            $table->unique(['product_id', 'number']);
            $table->index('number');
            $table->foreignId('received_movement_id')->nullable()->constrained('stock_movements');
            $table->foreignId('outgoing_movement_id')->nullable()->constrained('stock_movements');
            $table->foreignId('invoice_line_id')->nullable()->constrained();
            $table->boolean('in_inspection')->default(false);
            $table->unsignedBigInteger('opening_cost_minor')->nullable();
            $table->char('opening_cost_currency', 3)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_serials');
    }
};
