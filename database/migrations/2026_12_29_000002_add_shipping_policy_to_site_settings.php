<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('site_settings') || Schema::hasColumn('site_settings', 'shipping_policy_body_en')) {
            return;
        }

        Schema::table('site_settings', function (Blueprint $table) {
            $table->string('shipping_policy_title_en', 255)->nullable();
            $table->string('shipping_policy_title_ar', 255)->nullable();
            $table->text('shipping_policy_body_en')->nullable();
            $table->text('shipping_policy_body_ar')->nullable();
        });

        $defaults = (require config_path('shipping_policy.php'))['defaults'];

        if (DB::table('site_settings')->exists()) {
            DB::table('site_settings')->update($defaults);
        } else {
            DB::table('site_settings')->insert($defaults + ['created_at' => now(), 'updated_at' => now()]);
        }

        Cache::forget('site_settings');
    }

    public function down(): void
    {
        if (Schema::hasTable('site_settings') && Schema::hasColumn('site_settings', 'shipping_policy_body_en')) {
            Schema::table('site_settings', function (Blueprint $table) {
                $table->dropColumn([
                    'shipping_policy_title_en',
                    'shipping_policy_title_ar',
                    'shipping_policy_body_en',
                    'shipping_policy_body_ar',
                ]);
            });
        }
    }
};
