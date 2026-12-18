<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('people', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('telegram_id')->unique();
            $table->string('telegram_username')->nullable();
            $table->string('telegram_first_name')->nullable();
            $table->string('telegram_last_name')->nullable();
            $table->string('real_name');
            $table->string('department')->nullable();
            $table->timestamps();
        });

        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->constrained('people')->cascadeOnDelete();
            // MAC is the real identity of a device. Null until a lookup finds it.
            $table->string('mac', 17)->nullable()->unique();
            $table->string('last_ip', 45);
            $table->string('platform')->nullable();   // Telegram platform: ios, android, tdesktop, macos, web, pairing
            $table->string('label')->nullable();      // e.g. "iPhone", "Android phone", "Windows PC"
            $table->text('user_agent')->nullable();
            $table->string('lookup_source')->nullable(); // meraki, ruijie, or null if not found yet
            $table->string('network_id')->nullable();    // Meraki network the client was found in
            $table->string('ssid')->nullable();
            $table->string('ap_name')->nullable();
            $table->string('manufacturer')->nullable();
            $table->string('os')->nullable();
            $table->timestamp('named_in_controller_at')->nullable();
            $table->string('naming_note')->nullable();
            $table->timestamp('first_seen_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
            $table->index(['person_id', 'last_ip']);
        });

        Schema::create('checkins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->constrained('people')->cascadeOnDelete();
            $table->foreignId('device_id')->nullable()->constrained('devices')->nullOnDelete();
            $table->string('ip', 45);
            $table->string('mac', 17)->nullable();
            $table->string('platform')->nullable();
            $table->text('user_agent')->nullable();
            $table->string('via'); // telegram or pairing
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('pairing_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->constrained('people')->cascadeOnDelete();
            $table->string('code', 8)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pairing_codes');
        Schema::dropIfExists('checkins');
        Schema::dropIfExists('devices');
        Schema::dropIfExists('people');
    }
};
