<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registrants', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();     // shown to the registrant, e.g. REG-7KQ2M9
            $table->string('full_name', 150);
            $table->string('phone', 20)->unique();         // stored cleaned: 0XXXXXXXXX
            $table->string('email', 150)->unique();
            $table->string('region', 40)->index();
            $table->string('residential_location', 150);
            $table->timestamp('email_sent_at')->nullable();
            $table->timestamp('sms_sent_at')->nullable();
            $table->timestamp('checked_in_at')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->index('created_at');
        });

        Schema::create('sms_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registrant_id')->nullable()->constrained()->nullOnDelete();
            $table->string('phone', 20);
            $table->string('purpose', 30)->default('general');
            $table->text('message');
            $table->boolean('success')->default(false);
            $table->string('response', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_logs');
        Schema::dropIfExists('registrants');
    }
};
