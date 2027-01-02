<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'customer_email')) {
                $table->string('customer_email', 255)->nullable()->after('customer_mobile');
            }
            if (! Schema::hasColumn('orders', 'udf1')) {
                $table->string('udf1', 255)->nullable()->after('remark2');
            }
            if (! Schema::hasColumn('orders', 'udf2')) {
                $table->string('udf2', 255)->nullable()->after('udf1');
            }
            if (! Schema::hasColumn('orders', 'udf3')) {
                $table->string('udf3', 255)->nullable()->after('udf2');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            foreach (['customer_email', 'udf1', 'udf2', 'udf3'] as $column) {
                if (Schema::hasColumn('orders', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
