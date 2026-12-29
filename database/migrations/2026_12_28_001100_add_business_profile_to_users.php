<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'profile_pending')) {
                $table->boolean('profile_pending')->default(false);
            }
            if (! Schema::hasColumn('users', 'website_url')) {
                $table->string('website_url', 500)->nullable();
            }
            if (! Schema::hasColumn('users', 'app_url')) {
                $table->string('app_url', 500)->nullable();
            }
            if (! Schema::hasColumn('users', 'whatsapp_no')) {
                $table->string('whatsapp_no', 20)->nullable();
            }
            if (! Schema::hasColumn('users', 'business_category')) {
                $table->string('business_category', 100)->nullable();
            }
            if (! Schema::hasColumn('users', 'business_logo')) {
                $table->string('business_logo', 255)->nullable();
            }
        });
    }

    public function down(): void
    {
        $columns = array_values(array_filter(
            ['profile_pending', 'website_url', 'app_url', 'whatsapp_no', 'business_category', 'business_logo'],
            fn (string $column) => Schema::hasColumn('users', $column)
        ));
        if ($columns) {
            Schema::table('users', fn (Blueprint $table) => $table->dropColumn($columns));
        }
    }
};
