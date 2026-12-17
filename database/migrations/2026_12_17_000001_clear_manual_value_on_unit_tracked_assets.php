<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Clear any erroneous manual_value stored on unit-tracked investment assets.
     */
    public function up(): void
    {
        DB::table('asset_accounts')
            ->whereIn('type', [
                'stock',
                'mutual_fund',
                'crypto',
                'other_investment',
                'gold',
            ])
            ->whereNotNull('manual_value')
            ->update(['manual_value' => null]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Data cleanup migration; no destructive rollback needed.
    }
};
