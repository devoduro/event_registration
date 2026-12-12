<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Every email attempt, like sms_logs: who, what, and the exact error when it fails.
        Schema::create('email_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registrant_id')->nullable()->constrained()->nullOnDelete();
            $table->string('email', 150);
            $table->string('subject', 200)->nullable();
            $table->string('purpose', 30)->default('registration');
            $table->boolean('success')->default(false);
            $table->text('response')->nullable();
            $table->string('mailer', 30)->nullable();
            $table->timestamps();
            $table->index(['success', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_logs');
    }
};
