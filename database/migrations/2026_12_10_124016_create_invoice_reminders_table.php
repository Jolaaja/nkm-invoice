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
        Schema::create('invoice_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->restrictOnDelete();
            $table->string('recipient');
            $table->date('sent_for');
            $table->string('reminder_type', 24);
            $table->string('status', 16)->default('pending');
            $table->timestamp('sent_at')->nullable();
            $table->string('failure_code', 40)->nullable();
            $table->timestamps();
            $table->unique(['invoice_id', 'reminder_type']);
            $table->index(['status', 'sent_for']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoice_reminders');
    }
};
