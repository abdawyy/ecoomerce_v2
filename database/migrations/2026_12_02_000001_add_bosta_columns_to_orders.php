<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('orders')) {
            return;
        }

        if (! Schema::hasColumn('orders', 'bosta_delivery_id')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->string('bosta_delivery_id', 64)->nullable();
            });
        }

        if (! Schema::hasColumn('orders', 'bosta_tracking_number')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->string('bosta_tracking_number', 64)->nullable()->index();
            });
        }

        if (! Schema::hasColumn('orders', 'bosta_error')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->text('bosta_error')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('orders')) {
            return;
        }

        if (Schema::hasColumn('orders', 'bosta_tracking_number')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropIndex(['bosta_tracking_number']);
            });
        }

        $columns = array_values(array_filter([
            Schema::hasColumn('orders', 'bosta_delivery_id') ? 'bosta_delivery_id' : null,
            Schema::hasColumn('orders', 'bosta_tracking_number') ? 'bosta_tracking_number' : null,
            Schema::hasColumn('orders', 'bosta_error') ? 'bosta_error' : null,
        ]));

        if ($columns !== []) {
            Schema::table('orders', function (Blueprint $table) use ($columns) {
                $table->dropColumn($columns);
            });
        }
    }
};
