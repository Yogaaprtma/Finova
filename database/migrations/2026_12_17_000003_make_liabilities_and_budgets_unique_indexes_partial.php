<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Replace full-table unique constraints on soft-deleted liabilities & budgets
     * with partial unique indexes (WHERE deleted_at IS NULL) so users can safely
     * re-create a deleted liability name or budget period without unique conflicts.
     */
    public function up(): void
    {
        $driver = DB::getDriverName();

        if (in_array($driver, ['pgsql', 'sqlite'], true)) {
            Schema::table('liabilities', function (Blueprint $table) {
                $table->dropUnique(['user_id', 'name']);
            });

            DB::statement(
                'CREATE UNIQUE INDEX liabilities_user_id_name_active_unique ON liabilities (user_id, name) WHERE deleted_at IS NULL'
            );

            Schema::table('budgets', function (Blueprint $table) {
                $table->dropUnique(['user_id', 'period_start', 'period_end']);
            });

            DB::statement(
                'CREATE UNIQUE INDEX budgets_user_id_period_active_unique ON budgets (user_id, period_start, period_end) WHERE deleted_at IS NULL'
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
            DB::statement('DROP INDEX IF EXISTS liabilities_user_id_name_active_unique');
            Schema::table('liabilities', function (Blueprint $table) {
                $table->unique(['user_id', 'name']);
            });

            DB::statement('DROP INDEX IF EXISTS budgets_user_id_period_active_unique');
            Schema::table('budgets', function (Blueprint $table) {
                $table->unique(['user_id', 'period_start', 'period_end']);
            });
        }
    }
};
