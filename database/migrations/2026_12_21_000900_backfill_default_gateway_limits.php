<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('gateway_connections')) {
            return;
        }

        DB::table('gateway_connections')->where(function ($query) {
            $query->whereNull('min_amount')->orWhere('min_amount', '<=', 0);
        })->update(['min_amount' => '50.00']);

        DB::table('gateway_connections')->where(function ($query) {
            $query->whereNull('max_amount')->orWhere('max_amount', '<=', 0);
        })->update(['max_amount' => '50000.00']);

        if (Schema::hasColumn('gateway_connections', 'daily_limit')) {
            DB::table('gateway_connections')->where(function ($query) {
                $query->whereNull('daily_limit')->orWhere('daily_limit', '<=', 0);
            })->update(['daily_limit' => '100000.00']);
        }

        if (Schema::hasColumn('gateway_connections', 'monthly_limit')) {
            DB::table('gateway_connections')->where(function ($query) {
                $query->whereNull('monthly_limit')->orWhere('monthly_limit', '<=', 0);
            })->update(['monthly_limit' => '5000000.00']);
        }

        if (Schema::hasColumn('gateway_connections', 'usage_limit')) {
            DB::table('gateway_connections')->where(function ($query) {
                $query->whereNull('usage_limit')->orWhere('usage_limit', '<=', 0);
            })->update(['usage_limit' => '10000000.00']);
        }

        if (Schema::hasColumn('gateway_connections', 'usage_total')) {
            DB::table('gateway_connections')->whereNull('usage_total')->update(['usage_total' => '0.00']);
        }
    }

    public function down(): void
    {
        // Defaults stay in place; nothing to reverse safely.
    }
};
