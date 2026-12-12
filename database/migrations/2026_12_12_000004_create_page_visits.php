<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per visit to a public page (repeat views by the same visitor within 30 minutes are not recorded).
        Schema::create('page_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('page', 20);                    // event | home
            $table->char('visitor', 40)->index();          // anonymous hash of IP + browser; counts unique visitors
            $table->string('ip_masked', 45)->nullable();   // e.g. 41.66.x.x, never the full address
            $table->string('source', 30)->default('Direct');
            $table->string('referrer', 255)->nullable();
            $table->string('device', 10)->nullable();      // Mobile | Tablet | Desktop
            $table->string('browser', 30)->nullable();
            $table->string('os', 30)->nullable();
            $table->boolean('registered')->default(false); // this visitor went on to register for the event
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['event_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_visits');
    }
};
