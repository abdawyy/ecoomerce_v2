<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('vouchers')) {
            Schema::create('vouchers', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->decimal('amount', 10, 2);
                $table->decimal('min_order_amount', 10, 2)->nullable();
                $table->date('expiry_date')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (Schema::hasTable('orders') && ! Schema::hasColumn('orders', 'voucher_id')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->unsignedBigInteger('voucher_id')->nullable();
                $table->string('voucher_name')->nullable();
                $table->decimal('voucher_discount', 10, 2)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'voucher_id')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn(['voucher_id', 'voucher_name', 'voucher_discount']);
            });
        }

        Schema::dropIfExists('vouchers');
    }
};
