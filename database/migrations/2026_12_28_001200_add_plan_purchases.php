<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscription_plan', function (Blueprint $table) {
            $table->boolean('recommended')->default(false);
            $table->string('icon', 20)->nullable();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('plan_id')->nullable();
            $table->string('plan_name', 100)->nullable();
            $table->decimal('plan_amount', 14, 2)->nullable();
            $table->unsignedInteger('qr_limit')->nullable();
            $table->unsignedInteger('qr_used')->default(0);
        });

        Schema::table('site_settings', function (Blueprint $table) {
            $table->unsignedBigInteger('plan_gateway_id')->nullable();
        });

        Schema::create('plan_purchases', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->unsignedBigInteger('plan_id');
            $table->unsignedBigInteger('order_record_id')->unique();
            $table->string('plan_name', 100);
            $table->unsignedTinyInteger('quantity');
            $table->decimal('amount', 14, 2);
            $table->unsignedInteger('days');
            $table->unsignedInteger('qr_requests');
            $table->string('status', 10)->default('PENDING')->index();
            $table->date('expires_on')->nullable();
            $table->dateTime('created_at');
            $table->dateTime('activated_at')->nullable();
        });

        if (DB::table('subscription_plan')->doesntExist()) {
            $plans = [
                ['Starter', 1299, 28, 4999, 'award', false],
                ['Startup', 1999, 28, 8599, 'star', false],
                ['Business', 2499, 28, 11999, 'briefcase', true],
                ['Business +', 4999, 28, 24999, 'archive', false],
                ['Starter', 3899, 84, 16499, 'award', true],
                ['Startup', 5999, 84, 28399, 'star', true],
                ['Business', 7499, 84, 39599, 'briefcase', true],
                ['Business +', 14999, 84, 82449, 'archive', true],
            ];
            foreach ($plans as [$name, $amount, $days, $qr, $icon, $recommended]) {
                DB::table('subscription_plan')->insert([
                    'plan_name' => $name, 'amount' => $amount, 'expiry' => (string) $days, 'status' => 'Active',
                    'date' => now(), 'qr_requests' => (string) $qr, 'icon' => $icon, 'recommended' => $recommended,
                    'zero_txn_fee' => 1, 'realtime_txn' => 1, 'no_amount_limit' => 1, 'dynamic_qr' => 1,
                    'api_access' => 1, 'accept_all_upi' => 1, 'support_247' => 1, 'custom_checkout' => 0,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_purchases');
        Schema::table('site_settings', fn (Blueprint $table) => $table->dropColumn('plan_gateway_id'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['plan_id', 'plan_name', 'plan_amount', 'qr_limit', 'qr_used']));
        Schema::table('subscription_plan', fn (Blueprint $table) => $table->dropColumn(['recommended', 'icon']));
    }
};
