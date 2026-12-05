<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone', 25)->nullable()->index();
            $table->unique(['name', 'phone']);
            $table->timestamps();
        });

        foreach (['invoices', 'quotations'] as $document) {
            Schema::table($document, function (Blueprint $table) {
                $table->foreignId('customer_id')->nullable()->constrained();
            });
        }
    }

    public function down(): void
    {
        foreach (['invoices', 'quotations'] as $document) {
            Schema::table($document, fn (Blueprint $table) => $table->dropConstrainedForeignId('customer_id'));
        }
        Schema::dropIfExists('customers');
    }
};
