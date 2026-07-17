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
            $table->decimal('price', 10, 2)->nullable()->after('device_limit');
            $table->string('currency', 3)->default('KES')->after('price');
            $table->boolean('is_paid_voucher')->default(false)->after('currency');
            $table->string('name')->nullable()->after('code');
            $table->text('description')->nullable()->after('name');
            $table->boolean('is_active_for_purchase')->default(true)->after('is_paid_voucher');
            $table->integer('sort_order')->default(0)->after('is_active_for_purchase');
            $table->decimal('discount_percentage', 5, 2)->nullable()->after('sort_order');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vouchers', function (Blueprint $table) {
            $table->dropColumn([
                'price',
                'currency',
                'is_paid_voucher',
                'name',
                'description',
                'is_active_for_purchase',
                'sort_order',
                'discount_percentage',
            ]);
        });
    }
};
