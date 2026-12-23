<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guest_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('mac', 17)->index();
            $table->string('network_id');
            $table->string('ssid')->index();
            $table->string('ip', 45)->nullable();
            $table->string('ap_name')->nullable();
            $table->string('manufacturer')->nullable();
            $table->string('os')->nullable();
            $table->string('description')->nullable();
            $table->timestamp('started_at')->index();
            $table->timestamp('last_seen_at')->index();
            $table->timestamp('ended_at')->nullable()->index();
        });

        Schema::create('guest_devices', function (Blueprint $table) {
            $table->id();
            $table->string('mac', 17)->unique();
            $table->string('status', 20)->default('watch'); // watch, trusted, blocked
            $table->string('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guest_devices');
        Schema::dropIfExists('guest_sessions');
    }
};
