<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('home_brand_tiles')) {
            Schema::create('home_brand_tiles', function (Blueprint $table) {
                $table->id();
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->string('image_path');
                $table->unsignedBigInteger('type_id');
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('type') || DB::table('home_brand_tiles')->exists()) {
            return;
        }

        $starter = [
            'Columbia' => 'assets/img/brands/columbia.svg',
            'GUESS' => 'assets/img/brands/guess.svg',
            'Hugo Boss' => 'assets/img/brands/hugo-boss.svg',
            'Jack & Jones' => 'assets/img/brands/jack-and-jones.svg',
            'Karl Lagerfeld' => 'assets/img/brands/karl-lagerfeld.svg',
            "Levi's" => 'assets/img/brands/levis.svg',
            'Michael Kors' => 'assets/img/brands/michael-kors.svg',
            'Tommy Hilfiger' => 'assets/img/brands/tommy-hilfiger.svg',
        ];

        $types = DB::table('type')->where('is_active', 1)->get(['id', 'name']);
        $now = now();
        $rows = [];
        $order = 1;

        foreach ($starter as $name => $image) {
            $match = $types->first(function ($type) use ($name) {
                $normalize = function ($value) {
                    $value = mb_strtolower(trim((string) $value));
                    $value = str_replace(['’', '‘', '`', '´', '&amp;'], ["'", "'", "'", "'", '&'], $value);

                    return preg_replace('/\s+/', ' ', $value);
                };

                return $normalize($type->name) === $normalize($name);
            });

            if (! $match || ! is_file(public_path($image))) {
                continue;
            }

            $rows[] = [
                'sort_order' => $order,
                'image_path' => $image,
                'type_id' => $match->id,
                'is_active' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            $order++;
        }

        if ($rows !== []) {
            DB::table('home_brand_tiles')->insert($rows);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('home_brand_tiles');
    }
};
