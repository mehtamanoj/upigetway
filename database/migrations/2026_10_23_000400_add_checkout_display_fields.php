<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'redirect_url')) {
            Schema::table('users', function (Blueprint $table) {
                $table->text('redirect_url')->nullable()->after('callback_url');
            });
        }
        if (! Schema::hasColumn('gateway_connections', 'display_name')) {
            Schema::table('gateway_connections', function (Blueprint $table) {
                $table->string('display_name', 80)->nullable()->after('phone');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'redirect_url')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('redirect_url');
            });
        }
        if (Schema::hasColumn('gateway_connections', 'display_name')) {
            Schema::table('gateway_connections', function (Blueprint $table) {
                $table->dropColumn('display_name');
            });
        }
    }
};
