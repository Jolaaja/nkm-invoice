<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('company_profiles', function (Blueprint $table) {
            $table->string('tax_id', 40)->nullable();
            $table->string('business_registration_number', 40)->nullable();
            $table->string('bank_name', 120)->nullable();
            $table->string('bank_account_number', 80)->nullable();
            $table->string('bank_account_name', 160)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('company_profiles', function (Blueprint $table) {
            $table->dropColumn([
                'tax_id',
                'business_registration_number',
                'bank_name',
                'bank_account_number',
                'bank_account_name',
            ]);
        });
    }
};
