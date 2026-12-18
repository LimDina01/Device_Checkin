<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Local copy of Meraki's client list (IP -> MAC), refreshed every minute by meraki:sync-clients,
        // so check-ins don't each need a Meraki API call.
        Schema::create('meraki_clients', function (Blueprint $table) {
            $table->id();
            $table->string('network_id');
            $table->string('client_id')->nullable();
            $table->string('mac', 17);
            $table->string('ip', 45)->nullable()->index();
            $table->string('ssid')->nullable();
            $table->string('ap_name')->nullable();
            $table->string('manufacturer')->nullable();
            $table->string('os')->nullable();
            $table->string('description')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('synced_at')->index();
            $table->unique(['network_id', 'mac']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meraki_clients');
    }
};
