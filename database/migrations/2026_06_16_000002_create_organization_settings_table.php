<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organization_settings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('portal_mode')->nullable();
            $table->string('authentication_mode')->nullable();
            $table->boolean('ad_required')->default(false);
            $table->unsignedInteger('session_duration_minutes')->nullable();
            $table->unsignedInteger('returning_visitor_grace_minutes')->nullable();
            $table->string('primary_color')->nullable();
            $table->string('secondary_color')->nullable();
            $table->string('logo')->nullable();
            $table->string('banner')->nullable();
            $table->boolean('ad_enabled')->default(false);
            $table->boolean('analytics_enabled')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index('organization_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organization_settings');
    }
};
