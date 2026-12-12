<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('slug', 170)->unique();          // public link: /e/{slug}
            $table->text('description')->nullable();
            $table->string('venue', 200)->nullable();
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->unsignedInteger('capacity')->nullable(); // empty = no limit
            $table->dateTime('registration_closes_at')->nullable();
            $table->boolean('is_open')->default(true);      // registration on/off switch
            $table->text('sms_template')->nullable();       // empty = the default text from Settings
            $table->text('email_message')->nullable();      // extra paragraph in the confirmation email
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 60)->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::table('registrants', function (Blueprint $table) {
            $table->foreignId('event_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
        });

        // Registrations made before events existed go into one event built from the old .env values.
        if (DB::table('registrants')->exists()) {
            $name = config('event.name') ?: 'My Event';
            $id = DB::table('events')->insertGetId([
                'name' => $name, 'slug' => Str::slug($name) ?: 'event', 'venue' => config('event.venue'),
                'is_open' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('registrants')->update(['event_id' => $id]);
        }

        // The same person may register for different events, but only once per event.
        Schema::table('registrants', function (Blueprint $table) {
            $table->dropUnique(['phone']);
            $table->dropUnique(['email']);
            $table->unique(['event_id', 'phone']);
            $table->unique(['event_id', 'email']);
            $table->index('phone');
            $table->index('email');
        });
    }

    public function down(): void
    {
        Schema::table('registrants', function (Blueprint $table) {
            $table->dropUnique(['event_id', 'phone']);
            $table->dropUnique(['event_id', 'email']);
            $table->dropConstrainedForeignId('event_id');
        });
        Schema::dropIfExists('settings');
        Schema::dropIfExists('events');
    }
};
