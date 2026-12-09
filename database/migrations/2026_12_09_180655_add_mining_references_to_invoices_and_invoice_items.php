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
        Schema::table('invoices', function (Blueprint $table) {
            $table->string('purchase_order_number', 100)->nullable()->after('due_at');
        });

        Schema::table('invoice_items', function (Blueprint $table) {
            $table->string('unit', 30)->nullable()->after('quantity');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('invoice_items', function (Blueprint $table) {
            $table->dropColumn('unit');
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn('purchase_order_number');
        });
    }
};
