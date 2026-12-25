<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('announcements', function (Blueprint $table) {
            $table->id('id');
            $table->string('title', 255)->nullable();
            $table->text('message')->nullable();
            $table->dateTime('created_at')->nullable();
        });

        Schema::create('api_settings', function (Blueprint $table) {
            $table->id('id');
            $table->string('whatsapp_api_url', 255)->nullable();
            $table->string('sender_id', 50)->nullable();
            $table->string('api_key', 100)->nullable();
            $table->string('sender_email', 100)->nullable();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id('id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('action', 255)->nullable();
            $table->text('details')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->index('user_id');
        });

        Schema::create('bharatpe_tokens', function (Blueprint $table) {
            $table->id('id');
            $table->string('user_token', 255)->nullable();
            $table->string('phoneNumber', 255)->nullable();
            $table->string('token', 255)->nullable();
            $table->text('cookie')->nullable();
            $table->string('merchantId', 255)->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('date')->nullable();
            $table->string('status', 255)->nullable();
            $table->string('Upiid', 255)->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
        });

        Schema::create('callback_report', function (Blueprint $table) {
            $table->id('id');
            $table->string('order_id', 255)->nullable();
            $table->text('request_url')->nullable();
            $table->text('response')->nullable();
            $table->string('user_token', 255)->nullable();
            $table->string('mobile', 255)->nullable();
            $table->string('name', 255)->nullable();
            $table->dateTime('date')->nullable();
        });

        Schema::create('freecharge_token', function (Blueprint $table) {
            $table->id('id');
            $table->string('phoneNumber', 100)->nullable();
            $table->string('user_token', 255)->nullable();
            $table->text('app_fc')->nullable();
            $table->string('Upiid', 100)->nullable();
            $table->string('status', 20)->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->dateTime('date')->nullable();
        });

        Schema::create('googlepay_tokens', function (Blueprint $table) {
            $table->id('id');
            $table->string('user_token', 255)->nullable();
            $table->string('phoneNumber', 255)->nullable();
            $table->string('Instance_Id', 255)->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('date')->nullable();
            $table->string('status', 255)->nullable();
            $table->string('Upiid', 255)->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
        });

        Schema::create('googlepay_transactions', function (Blueprint $table) {
            $table->id('id');
            $table->string('user_token', 255)->nullable();
            $table->decimal('amount', 14, 2)->nullable();
            $table->string('customer_name', 255)->nullable();
            $table->string('company_name', 255)->nullable();
            $table->date('date')->nullable();
            $table->string('utr', 255)->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->integer('paymentTimestamp')->nullable();
        });

        Schema::create('hdfc', function (Blueprint $table) {
            $table->id('id');
            $table->string('number', 255)->nullable();
            $table->string('seassion', 255)->nullable();
            $table->string('device_id', 255)->nullable();
            $table->string('user_token', 255)->nullable();
            $table->string('pin', 255)->nullable();
            $table->string('upi_hdfc', 255)->nullable();
            $table->string('UPI', 255)->nullable();
            $table->string('tidlist', 255)->nullable();
            $table->dateTime('date')->nullable();
            $table->string('status', 255)->nullable();
            $table->string('mobile', 255)->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
        });

        Schema::create('mobikwik_token', function (Blueprint $table) {
            $table->id('id');
            $table->string('user_token', 255)->nullable();
            $table->string('phoneNumber', 255)->nullable();
            $table->string('Authorization', 255)->nullable();
            $table->string('merchant_upi', 255)->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('date')->nullable();
            $table->string('status', 255)->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id('id');
            $table->string('order_id', 255);
            $table->string('user_token', 255)->nullable();
            $table->string('status', 32)->default('PENDING');
            $table->decimal('amount', 14, 2);
            $table->string('utr', 255)->nullable();
            $table->text('plan_id')->nullable();
            $table->text('customer_name')->nullable();
            $table->text('customer_mobile')->nullable();
            $table->text('redirect_url')->nullable();
            $table->text('remark1')->nullable();
            $table->text('remark2')->nullable();
            $table->text('gateway_txn')->nullable();
            $table->text('method')->nullable();
            $table->text('HDFC_TXNID')->nullable();
            $table->text('upiLink')->nullable();
            $table->text('description')->nullable();
            $table->string('byteTransactionId', 255)->nullable();
            $table->dateTime('create_date')->nullable();
            $table->string('paytm_txn_ref', 255)->nullable();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('gateway_id')->nullable();
            $table->string('payee_vpa')->nullable();
            $table->string('submitted_utr', 64)->nullable();
            $table->unique(['user_id', 'order_id']);
            $table->index(['user_id', 'status', 'create_date']);
        });

        Schema::create('payment_links', function (Blueprint $table) {
            $table->id('id');
            $table->string('link_token', 255);
            $table->string('order_id', 255);
            $table->string('payee_vpa', 100)->nullable();
            $table->dateTime('created_at')->nullable();
            $table->integer('expiry_seconds')->default(7200);
            $table->unsignedBigInteger('order_record_id')->nullable()->unique();
            $table->unique('link_token');
        });

        Schema::create('payout_requests', function (Blueprint $table) {
            $table->id('id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->decimal('amount', 14, 2)->nullable();
            $table->string('status', 255)->default('Pending');
            $table->dateTime('requested_at')->nullable();
            $table->dateTime('processed_at')->nullable();
            $table->index('user_id');
        });

        Schema::create('paytm_tokens', function (Blueprint $table) {
            $table->id('id');
            $table->string('user_token', 255)->nullable();
            $table->string('phoneNumber', 255)->nullable();
            $table->string('MID', 255)->nullable();
            $table->string('Upiid', 255)->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('date')->nullable();
            $table->string('status', 255)->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
        });

        Schema::create('phonepe_tokens', function (Blueprint $table) {
            $table->id('sl');
            $table->string('user_token', 255)->nullable();
            $table->text('phoneNumber')->nullable();
            $table->text('userId')->nullable();
            $table->text('token')->nullable();
            $table->text('refreshToken')->nullable();
            $table->text('name')->nullable();
            $table->text('device_data')->nullable();
            $table->string('status', 255)->nullable();
            $table->dateTime('date')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
        });

        Schema::create('reports', function (Blueprint $table) {
            $table->id('id');
            $table->text('transactionId')->nullable();
            $table->text('status')->nullable();
            $table->string('order_id', 255)->nullable();
            $table->text('vpa')->nullable();
            $table->text('paymentApp')->nullable();
            $table->decimal('amount', 14, 2)->nullable();
            $table->string('user_token', 255)->nullable();
            $table->string('UTR', 255)->nullable();
            $table->text('description')->nullable();
            $table->dateTime('date')->nullable();
            $table->string('mobile', 255)->nullable();
            $table->string('user_name', 255)->nullable();
            $table->string('merchantTransactionId', 255)->nullable();
            $table->string('transactionNote', 255)->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->index('user_id');
        });

        Schema::create('sbi_token', function (Blueprint $table) {
            $table->id('id');
            $table->string('phoneNumber', 50)->nullable();
            $table->string('merchant_username', 100)->nullable();
            $table->text('merchant_session')->nullable();
            $table->text('merchant_csrftoken')->nullable();
            $table->string('merchant_token', 150)->nullable();
            $table->string('merchant_upi', 100)->nullable();
            $table->string('status', 30)->nullable();
            $table->string('user_token', 255)->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->dateTime('date')->nullable();
        });

        Schema::create('settlement', function (Blueprint $table) {
            $table->id('id');
            $table->unsignedBigInteger('userid')->nullable();
            $table->decimal('amount', 14, 2)->nullable();
            $table->string('utr_no', 50)->nullable();
            $table->integer('status')->nullable();
            $table->text('remark')->nullable();
            $table->dateTime('date')->nullable();
        });

        Schema::create('site_settings', function (Blueprint $table) {
            $table->id('id');
            $table->string('brand_name', 255)->nullable();
            $table->string('logo_url', 255)->nullable();
            $table->string('site_link', 255)->nullable();
            $table->string('whatsapp_number', 20)->nullable();
            $table->string('copyright_text', 255)->nullable();
        });

        Schema::create('store_id', function (Blueprint $table) {
            $table->id('sl');
            $table->string('user_token', 255)->nullable();
            $table->text('unitId')->nullable();
            $table->text('roleName')->nullable();
            $table->text('groupValue')->nullable();
            $table->text('groupId')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
        });

        Schema::create('subscription_plan', function (Blueprint $table) {
            $table->id('id');
            $table->string('plan_name', 100)->nullable();
            $table->decimal('amount', 14, 2)->nullable();
            $table->string('expiry', 50)->nullable();
            $table->string('status', 10)->nullable();
            $table->dateTime('date')->nullable();
            $table->integer('zero_txn_fee')->nullable();
            $table->integer('realtime_txn')->nullable();
            $table->integer('no_amount_limit')->nullable();
            $table->integer('hdfc_vyapar')->nullable();
            $table->integer('dynamic_qr')->nullable();
            $table->integer('direct_upi')->nullable();
            $table->integer('accept_all_upi')->nullable();
            $table->integer('support_247')->nullable();
            $table->integer('instant_settlement')->nullable();
            $table->integer('api_access')->nullable();
            $table->integer('custom_checkout')->nullable();
            $table->integer('whatsapp_support')->nullable();
            $table->string('qr_requests', 50)->nullable();
            $table->string('txn_limit', 50)->nullable();
            $table->integer('branding')->nullable();
        });

        Schema::create('support_tickets', function (Blueprint $table) {
            $table->id('id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('subject', 255)->nullable();
            $table->string('status', 255)->default('Open');
            $table->dateTime('created_at')->nullable();
            $table->index('user_id');
        });

        Schema::create('ticket_replies', function (Blueprint $table) {
            $table->id('id');
            $table->integer('ticket_id')->nullable();
            $table->string('sender', 255)->nullable();
            $table->text('message')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->index('ticket_id');
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id('id');
            $table->string('name', 255);
            $table->string('mobile', 255);
            $table->string('role', 255)->default('User');
            $table->string('password', 255);
            $table->string('is_otp', 255)->default('NO');
            $table->string('otp', 6)->nullable();
            $table->dateTime('otp_expiry')->nullable();
            $table->string('whatsapp_alert', 255)->default('NO');
            $table->string('email_alert', 255)->default('NO');
            $table->string('email', 255);
            $table->string('company', 255)->nullable();
            $table->string('pin', 255)->nullable();
            $table->string('pan', 255)->nullable();
            $table->string('aadhaar', 255)->nullable();
            $table->string('location', 255)->nullable();
            $table->string('user_token', 255);
            $table->date('expiry')->nullable();
            $table->text('callback_url')->nullable();
            $table->text('bptoken')->nullable();
            $table->text('upiid')->nullable();
            $table->integer('acc_lock')->default(0);
            $table->string('acc_ban', 10)->default('off');
            $table->text('upi_id')->nullable();
            $table->string('phonepe_connected', 3)->default('No');
            $table->string('hdfc_connected', 3)->default('No');
            $table->string('paytm_connected', 3)->default('No');
            $table->string('bharatpe_connected', 3)->default('No');
            $table->string('googlepay_connected', 3)->default('No');
            $table->string('mobikwik_connected', 255)->default('No');
            $table->string('sbi_connected', 255)->default('No');
            $table->string('freecharge_connected', 255)->default('No');
            $table->string('amazonpay_connected', 3)->default('No');
            $table->string('instance_id', 255)->nullable();
            $table->string('instance_secret', 255)->nullable();
            $table->string('fixed_navbar', 50)->nullable();
            $table->string('fixed_layout', 50)->nullable();
            $table->string('sidebar_layout', 50)->nullable();
            $table->string('box_style', 50)->nullable();
            $table->string('theme_color', 50)->nullable();
            $table->string('otp_status', 255)->default('Off');
            $table->string('payment_theme', 50)->default('theme_default');
            $table->rememberToken();
            $table->timestamp('email_verified_at')->nullable();
            $table->decimal('wallet', 14, 2)->default(0);
            $table->string('plan')->nullable();
            $table->string('callback_secret', 64)->nullable();
            $table->unique('mobile');
            $table->unique('email');
            $table->unique('user_token');
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('ticket_replies');
        Schema::dropIfExists('support_tickets');
        Schema::dropIfExists('subscription_plan');
        Schema::dropIfExists('store_id');
        Schema::dropIfExists('site_settings');
        Schema::dropIfExists('settlement');
        Schema::dropIfExists('sbi_token');
        Schema::dropIfExists('reports');
        Schema::dropIfExists('phonepe_tokens');
        Schema::dropIfExists('paytm_tokens');
        Schema::dropIfExists('payout_requests');
        Schema::dropIfExists('payment_links');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('mobikwik_token');
        Schema::dropIfExists('hdfc');
        Schema::dropIfExists('googlepay_transactions');
        Schema::dropIfExists('googlepay_tokens');
        Schema::dropIfExists('freecharge_token');
        Schema::dropIfExists('callback_report');
        Schema::dropIfExists('bharatpe_tokens');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('api_settings');
        Schema::dropIfExists('announcements');
    }
};
