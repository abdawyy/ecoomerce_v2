<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('products') || Schema::hasColumn('products', 'size_chart_path')) {
            return;
        }

        Schema::table('products', function (Blueprint $table) {
            $table->string('size_chart_path')->nullable();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('products') || ! Schema::hasColumn('products', 'size_chart_path')) {
            return;
        }

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('size_chart_path');
        });
    }
};
