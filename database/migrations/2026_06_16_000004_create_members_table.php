<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('members', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('member_group_id')->nullable()->constrained()->nullOnDelete();
            $table->string('member_number')->index();
            $table->string('full_name');
            $table->string('email')->nullable()->index();
            $table->string('phone')->nullable();
            $table->string('password')->nullable();
            $table->string('member_type')->nullable();
            $table->string('status')->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index('organization_id');
            $table->unique(['id', 'organization_id']);
            $table->unique(['organization_id', 'member_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('members');
    }
};
