<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('terms_acceptances', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('wifi_session_id')->constrained()->cascadeOnDelete();
            $table->timestamp('accepted_at');
            $table->ipAddress('ip_address')->nullable();
            $table->timestamps();

            $table->index('organization_id');
            $table->index('wifi_session_id');
            $table->foreign(['wifi_session_id', 'organization_id'])
                ->references(['id', 'organization_id'])
                ->on('wifi_sessions')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('terms_acceptances');
    }
};
