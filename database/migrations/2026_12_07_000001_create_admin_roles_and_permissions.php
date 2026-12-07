<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('roles')) {
            Schema::create('roles', function (Blueprint $table) {
                $table->integer('id', true);
                $table->string('key', 50)->unique();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('permissions')) {
            Schema::create('permissions', function (Blueprint $table) {
                $table->integer('id', true);
                $table->string('key', 50)->unique();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('permission_role')) {
            Schema::create('permission_role', function (Blueprint $table) {
                $table->integer('role_id');
                $table->integer('permission_id');
                $table->primary(['role_id', 'permission_id']);
                $table->foreign('role_id')->references('id')->on('roles')->cascadeOnDelete();
                $table->foreign('permission_id')->references('id')->on('permissions')->cascadeOnDelete();
            });
        }

        if (Schema::hasTable('admins') && ! Schema::hasColumn('admins', 'role_id')) {
            Schema::table('admins', function (Blueprint $table) {
                $table->integer('role_id')->nullable();
                $table->foreign('role_id')->references('id')->on('roles')->nullOnDelete();
            });
        }

        $now = now();
        $sections = [
            'dashboard',
            'analytics',
            'orders',
            'messages',
            'customers',
            'products',
            'categories',
            'discounts',
            'branding',
            'home_cards',
            'home_brands',
            'seo',
            'guides',
            'catalog_filters',
            'cities',
            'types',
            'seasons',
            'admins',
        ];

        foreach ($sections as $key) {
            DB::table('permissions')->updateOrInsert(
                ['key' => $key],
                ['updated_at' => $now, 'created_at' => $now]
            );
        }

        foreach (['super_admin', 'operations'] as $key) {
            DB::table('roles')->updateOrInsert(
                ['key' => $key],
                ['updated_at' => $now, 'created_at' => $now]
            );
        }

        $permissionIds = DB::table('permissions')->pluck('id', 'key');
        $superId = DB::table('roles')->where('key', 'super_admin')->value('id');
        $operationsId = DB::table('roles')->where('key', 'operations')->value('id');

        foreach ($permissionIds as $id) {
            DB::table('permission_role')->updateOrInsert([
                'role_id' => $superId,
                'permission_id' => $id,
            ]);
        }

        foreach (['orders', 'messages', 'customers', 'products'] as $key) {
            DB::table('permission_role')->updateOrInsert([
                'role_id' => $operationsId,
                'permission_id' => $permissionIds[$key],
            ]);
        }

        if (Schema::hasTable('admins') && Schema::hasColumn('admins', 'role_id')) {
            DB::table('admins')->whereNull('role_id')->update(['role_id' => $superId]);
        }

        $email = 'shimaaanwar458@gmail.com';
        $existingId = DB::table('admins')->where('email', $email)->value('id');
        if ($existingId) {
            DB::table('admins')->where('id', $existingId)->update([
                'role_id' => $operationsId,
                'updated_at' => $now,
            ]);

            return;
        }

        $row = [
            'username' => 'shimaaanwar458',
            'email' => $email,
            'password' => '$2y$10$PPDVYqLNpqZk0PrcNEJ4WehbDUWQvRDHVekxANfG4lavVhBk9um0y',
            'is_active' => true,
            'role_id' => $operationsId,
            'created_at' => $now,
            'updated_at' => $now,
        ];
        if (Schema::hasColumn('admins', 'is_hidden')) {
            $row['is_hidden'] = false;
        }

        DB::table('admins')->insert($row);
    }

    public function down(): void
    {
        if (Schema::hasTable('admins') && Schema::hasColumn('admins', 'role_id')) {
            Schema::table('admins', function (Blueprint $table) {
                try {
                    $table->dropForeign(['role_id']);
                } catch (\Throwable $e) {
                }
                $table->dropColumn('role_id');
            });
        }

        Schema::dropIfExists('permission_role');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
    }
};
