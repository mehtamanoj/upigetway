<?php

use App\Models\GatewayConnection;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('gateway_connections', 'fingerprint')) {
            Schema::table('gateway_connections', function (Blueprint $table) {
                $table->string('fingerprint', 64)->nullable()->after('enabled');
            });
        }

        $index = collect(DB::select("SHOW INDEX FROM gateway_connections WHERE Key_name = 'gateway_connections_user_id_provider_unique'"));
        if ($index->isNotEmpty()) {
            Schema::table('gateway_connections', function (Blueprint $table) {
                $table->dropUnique(['user_id', 'provider']);
            });
        }

        GatewayConnection::query()->orderBy('id')->each(function (GatewayConnection $connection) {
            $connection->fingerprint = GatewayConnection::fingerprint($connection->provider, $connection->credentials ?? [], $connection->phone, $connection->upi_id);
            $connection->save();
        });

        $unique = collect(DB::select("SHOW INDEX FROM gateway_connections WHERE Key_name = 'gateway_connections_user_id_fingerprint_unique'"));
        if ($unique->isEmpty()) {
            Schema::table('gateway_connections', function (Blueprint $table) {
                $table->unique(['user_id', 'fingerprint']);
            });
        }
    }

    public function down(): void
    {
        Schema::table('gateway_connections', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'fingerprint']);
            $table->dropColumn('fingerprint');
            $table->unique(['user_id', 'provider']);
        });
    }
};
