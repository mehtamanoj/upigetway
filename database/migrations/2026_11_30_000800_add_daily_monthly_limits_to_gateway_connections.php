<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gateway_connections', function (Blueprint $table) {
            if (! Schema::hasColumn('gateway_connections', 'daily_limit')) {
                $table->decimal('daily_limit', 14, 2)->nullable()->after('usage_total');
            }
            if (! Schema::hasColumn('gateway_connections', 'monthly_limit')) {
                $table->decimal('monthly_limit', 14, 2)->nullable()->after('daily_limit');
            }
        });
    }

    public function down(): void
    {
        Schema::table('gateway_connections', function (Blueprint $table) {
            if (Schema::hasColumn('gateway_connections', 'monthly_limit')) {
                $table->dropColumn('monthly_limit');
            }
            if (Schema::hasColumn('gateway_connections', 'daily_limit')) {
                $table->dropColumn('daily_limit');
            }
        });
    }
};
