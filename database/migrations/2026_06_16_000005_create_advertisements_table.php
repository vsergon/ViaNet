<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('advertisements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('media_type');
            $table->string('file_path');
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->string('status')->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index('organization_id');
            $table->unique(['id', 'organization_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('advertisements');
    }
};
