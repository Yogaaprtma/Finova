<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Replace full-table unique constraints on soft-deleted tables with partial
     * unique indexes (WHERE deleted_at IS NULL) so users can re-create an asset
     * or category with the same name after deleting the previous one.
     */
    public function up(): void
    {
        $driver = DB::getDriverName();

        if (in_array($driver, ['pgsql', 'sqlite'], true)) {
            Schema::table('asset_accounts', function (Blueprint $table) {
                $table->dropUnique(['user_id', 'name']);
            });

            DB::statement(
                'CREATE UNIQUE INDEX asset_accounts_user_id_name_active_unique ON asset_accounts (user_id, name) WHERE deleted_at IS NULL'
            );

            Schema::table('categories', function (Blueprint $table) {
                $table->dropUnique(['user_id', 'name', 'type', 'parent_id']);
            });

            DB::statement(
                'CREATE UNIQUE INDEX categories_user_id_name_type_parent_active_unique ON categories (user_id, name, type, parent_id) WHERE deleted_at IS NULL'
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $driver = DB::getDriverName();

        if (in_array($driver, ['pgsql', 'sqlite'], true)) {
            DB::statement('DROP INDEX IF EXISTS asset_accounts_user_id_name_active_unique');
            Schema::table('asset_accounts', function (Blueprint $table) {
                $table->unique(['user_id', 'name']);
            });

            DB::statement('DROP INDEX IF EXISTS categories_user_id_name_type_parent_active_unique');
            Schema::table('categories', function (Blueprint $table) {
                $table->unique(['user_id', 'name', 'type', 'parent_id']);
            });
        }
    }
};
