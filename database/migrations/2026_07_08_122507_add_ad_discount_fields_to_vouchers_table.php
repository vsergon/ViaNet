<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('vouchers', function (Blueprint $table) {
            $table->boolean('allows_ad_discount')->default(false)->after('discount_percentage');
            $table->decimal('ad_discount_percentage', 5, 2)->nullable()->after('allows_ad_discount');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vouchers', function (Blueprint $table) {
            $table->dropColumn(['allows_ad_discount', 'ad_discount_percentage']);
        });
    }
};
