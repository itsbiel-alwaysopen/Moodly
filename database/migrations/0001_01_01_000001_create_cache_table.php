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
        Schema::create('cache', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->mediumText('value');
            $table->integer('expiration')->index();
        });

        Schema::create('cache_locks', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->string('owner');
            $table->integer('expiration')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cache');
        Schema::dropIfExists('cache_locks');
    }
};
Schema::create('email_verifications', function (Blueprint $table) {
    $table->id();
    $table->string('email', 100)->index();
    $table->string('code_hash');
    $table->text('encrypted_token');
    $table->string('cipher_ref', 50);
    $table->dateTime('expires_at');
    $table->dateTime('verified_at')->nullable();
    $table->timestamps();
});

Schema::create('mood_entries', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
    $table->date('date_key');
    $table->string('mood', 20);
    $table->json('tags')->nullable();     // Di native PHP disimpan sebagai JSON string di TEXT
    $table->json('triggers')->nullable(); // Di Laravel bisa langsung dicast ke array
    $table->text('note')->nullable();
    $table->timestamps();

    $table->unique(['user_id', 'date_key'], 'unique_user_date');
});

Schema::create('selfcheck_results', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
    $table->integer('score');
    $table->integer('max_score')->default(30);
    $table->string('level_title', 100);
    $table->timestamps();
});

Schema::create('event_registrations', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
    $table->string('user_name', 100)->nullable();
    $table->string('user_email', 100)->nullable();
    $table->string('event_title');
    $table->string('event_price', 50)->default('Gratis');
    $table->string('event_date', 100)->nullable();
    $table->text('notes')->nullable();
    $table->string('ticket_code', 50)->nullable();
    $table->string('zoom_link')->default('https://zoom.us/j/89241109281');
    $table->string('passcode', 50)->default('PULIH2026');
    $table->timestamps();
});

Schema::create('consultations', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
    $table->string('topic')->nullable();
    $table->text('notes')->nullable();
    $table->dateTime('consultation_date')->nullable();
    $table->timestamps();
});