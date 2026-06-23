<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wifi_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('member_id')->nullable()->constrained()->nullOnDelete();
            $table->string('device_mac')->nullable();
            $table->string('device_name')->nullable();
            $table->ipAddress('ip_address')->nullable();
            $table->string('browser')->nullable();
            $table->string('operating_system')->nullable();
            $table->string('device_fingerprint')->nullable()->index();
            $table->string('login_method')->nullable();
            $table->timestamp('session_start')->nullable();
            $table->timestamp('session_end')->nullable();
            $table->timestamps();

            $table->index('organization_id');
            $table->index('member_id');
            $table->unique(['id', 'organization_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wifi_sessions');
    }
};
