<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campaign_advertisements', function (Blueprint $table) {
            $table->foreignUuid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('campaign_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('advertisement_id')->constrained()->cascadeOnDelete();

            $table->primary(['campaign_id', 'advertisement_id']);
            $table->index('organization_id');
            $table->index('campaign_id');
            $table->index('advertisement_id');
            $table->foreign(['campaign_id', 'organization_id'])
                ->references(['id', 'organization_id'])
                ->on('campaigns')
                ->cascadeOnDelete();
            $table->foreign(['advertisement_id', 'organization_id'])
                ->references(['id', 'organization_id'])
                ->on('advertisements')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campaign_advertisements');
    }
};
