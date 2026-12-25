<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gateway_connections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('provider', 30);
            $table->string('phone', 20)->nullable();
            $table->string('upi_id', 100);
            $table->text('credentials')->nullable();
            $table->boolean('enabled')->default(false);
            $table->string('fingerprint', 64)->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'fingerprint']);
        });

        Schema::create('payment_receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('utr', 64)->unique();
            $table->string('source', 30);
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('wallet_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 14, 2);
            $table->string('description');
            $table->string('reference')->unique();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('webhook_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('attempts')->default(0);
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('next_attempt_at')->nullable();
            $table->string('last_error')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_deliveries');
        Schema::dropIfExists('wallet_entries');
        Schema::dropIfExists('payment_receipts');
        Schema::dropIfExists('gateway_connections');
    }
};
