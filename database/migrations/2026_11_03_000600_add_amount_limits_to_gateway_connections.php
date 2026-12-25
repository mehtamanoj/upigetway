<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gateway_connections', function (Blueprint $table) {
            if (! Schema::hasColumn('gateway_connections', 'min_amount')) {
                $table->decimal('min_amount', 14, 2)->nullable()->after('enabled');
            }
            if (! Schema::hasColumn('gateway_connections', 'max_amount')) {
                $table->decimal('max_amount', 14, 2)->nullable()->after('min_amount');
            }
        });
    }

    public function down(): void
    {
        Schema::table('gateway_connections', function (Blueprint $table) {
            if (Schema::hasColumn('gateway_connections', 'max_amount')) {
                $table->dropColumn('max_amount');
            }
            if (Schema::hasColumn('gateway_connections', 'min_amount')) {
                $table->dropColumn('min_amount');
            }
        });
    }
};
