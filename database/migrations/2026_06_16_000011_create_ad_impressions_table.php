<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ad_impressions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('advertisement_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('wifi_session_id')->constrained()->cascadeOnDelete();
            $table->timestamp('viewed_at')->nullable();
            $table->timestamps();

            $table->index('organization_id');
            $table->index('advertisement_id');
            $table->index('wifi_session_id');
            $table->foreign(['advertisement_id', 'organization_id'])
                ->references(['id', 'organization_id'])
                ->on('advertisements')
                ->cascadeOnDelete();
            $table->foreign(['wifi_session_id', 'organization_id'])
                ->references(['id', 'organization_id'])
                ->on('wifi_sessions')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ad_impressions');
    }
};
