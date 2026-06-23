<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vouchers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id');
            $table->uuid('access_profile_id')->nullable();
            $table->string('code')->unique();
            $table->integer('duration_minutes')->default(60);
            $table->integer('data_limit_mb')->nullable();
            $table->integer('device_limit')->default(1);
            $table->timestamp('expires_at')->nullable();
            $table->enum('status', ['active', 'used', 'expired', 'revoked'])->default('active');
            $table->uuid('used_by_wifi_session_id')->nullable();
            $table->timestamp('used_at')->nullable();
            $table->string('generated_by')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('organization_id')->references('id')->on('organizations')->onDelete('cascade');
            $table->foreign('access_profile_id')->references('id')->on('access_profiles')->onDelete('set null');
            $table->foreign('used_by_wifi_session_id')->references('id')->on('wifi_sessions')->onDelete('set null');
            $table->index(['organization_id', 'status']);
            $table->index(['organization_id', 'code']);
            $table->index('status');
            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vouchers');
    }
};
