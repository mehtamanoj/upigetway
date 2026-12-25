<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gateway_connections', function (Blueprint $table) {
            if (! Schema::hasColumn('gateway_connections', 'usage_limit')) {
                $table->decimal('usage_limit', 14, 2)->nullable()->after('max_amount');
            }
            if (! Schema::hasColumn('gateway_connections', 'usage_total')) {
                $table->decimal('usage_total', 14, 2)->nullable()->default(0)->after('usage_limit');
            }
        });
    }

    public function down(): void
    {
        Schema::table('gateway_connections', function (Blueprint $table) {
            if (Schema::hasColumn('gateway_connections', 'usage_total')) {
                $table->dropColumn('usage_total');
            }
            if (Schema::hasColumn('gateway_connections', 'usage_limit')) {
                $table->dropColumn('usage_limit');
            }
        });
    }
};
