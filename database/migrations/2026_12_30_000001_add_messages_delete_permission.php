<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('permissions') || ! Schema::hasTable('roles') || ! Schema::hasTable('permission_role')) {
            return;
        }

        $now = now();
        DB::table('permissions')->updateOrInsert(
            ['key' => 'messages_delete'],
            ['updated_at' => $now, 'created_at' => $now]
        );

        $permissionId = DB::table('permissions')->where('key', 'messages_delete')->value('id');
        $superId = DB::table('roles')->where('key', 'super_admin')->value('id');

        if ($permissionId && $superId) {
            DB::table('permission_role')->updateOrInsert([
                'role_id' => $superId,
                'permission_id' => $permissionId,
            ]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }

        $permissionId = DB::table('permissions')->where('key', 'messages_delete')->value('id');
        if ($permissionId && Schema::hasTable('permission_role')) {
            DB::table('permission_role')->where('permission_id', $permissionId)->delete();
        }

        DB::table('permissions')->where('key', 'messages_delete')->delete();
    }
};
