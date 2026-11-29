<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('products')) {
            return;
        }

        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'show_on_strip')) {
                $table->boolean('show_on_strip')->default(false)->after('is_highest');
            }
            if (! Schema::hasColumn('products', 'strip_flagged_at')) {
                $table->timestamp('strip_flagged_at')->nullable()->after('show_on_strip');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('products')) {
            return;
        }

        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'strip_flagged_at')) {
                $table->dropColumn('strip_flagged_at');
            }
            if (Schema::hasColumn('products', 'show_on_strip')) {
                $table->dropColumn('show_on_strip');
            }
        });
    }
};
