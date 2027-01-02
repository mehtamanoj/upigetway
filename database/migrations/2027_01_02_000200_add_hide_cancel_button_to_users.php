<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'hide_cancel_button')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('hide_cancel_button')->default(false);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'hide_cancel_button')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('hide_cancel_button');
            });
        }
    }
};
