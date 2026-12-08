<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;


return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('orders') || ! Schema::hasColumn('orders', 'status')) {
            return;
        }

        DB::table('orders')->whereIn('status', ['Processing', 'processing'])->update([
            'status' => 'Confirm Order',
        ]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('orders') || ! Schema::hasColumn('orders', 'status')) {
            return;
        }

        DB::table('orders')->where('status', 'Confirm Order')->update([
            'status' => 'Processing',
        ]);
    }
};
