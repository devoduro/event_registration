<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->string('flyer_path', 120)->nullable()->after('description'); // relative to public/uploads
            $table->boolean('flyer_in_email')->default(true)->after('flyer_path');
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn(['flyer_path', 'flyer_in_email']);
        });
    }
};
