<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_logos', function (Blueprint $table) {
            $table->id();
            $table->string('mime_type', 50);
            $table->mediumText('encoded_image');
        });

        Schema::create('business_settings', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->string('name')->default('Bonik');
            $table->text('address')->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('currency', 16)->default('BDT');
            $table->string('timezone')->default('Asia/Dhaka');
            $table->string('locale', 12)->default('en');
            $table->foreignId('logo_id')->nullable()->constrained('business_logos');
            $table->timestamps();
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->string('currency', 16)->default('BDT')->index();
            $table->json('seller_details')->nullable();
            $table->foreignId('seller_logo_id')->nullable()->constrained('business_logos');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('seller_logo_id');
            $table->dropIndex(['currency']);
            $table->dropColumn(['currency', 'seller_details']);
        });
        Schema::dropIfExists('business_settings');
        Schema::dropIfExists('business_logos');
    }
};
