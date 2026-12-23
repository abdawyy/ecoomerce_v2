<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Exact size names hidden by this one-time backfill.
     *
     * @var array<int, string>
     */
    private array $hiddenSizes = [
        'XXL',
        'XXXL',
        '4XL',
        '5XL',
        '6XL',
        'S/M',
        'L/XL',
        '10',
        '12',
        '14',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('product_items')) {
            return;
        }

        if (! Schema::hasColumn('product_items', 'is_visible')) {
            Schema::table('product_items', function (Blueprint $table) {
                $table->boolean('is_visible')->default(true);
            });
        }

        $ids = [];
        foreach (DB::table('product_items')->select('id', 'size')->orderBy('id')->cursor() as $row) {
            if (in_array((string) $row->size, $this->hiddenSizes, true)) {
                $ids[] = $row->id;
            }
        }

        if ($ids === []) {
            return;
        }

        foreach (array_chunk($ids, 500) as $chunk) {
            DB::table('product_items')->whereIn('id', $chunk)->update(['is_visible' => 0]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('product_items') || ! Schema::hasColumn('product_items', 'is_visible')) {
            return;
        }

        Schema::table('product_items', function (Blueprint $table) {
            $table->dropColumn('is_visible');
        });
    }
};
