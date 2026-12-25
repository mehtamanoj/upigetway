<?php

use App\Support\Money;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('orders', 'payable_amount')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->decimal('payable_amount', 14, 2)->nullable()->after('amount');
            });
        }

        DB::table('orders')->whereNull('payable_amount')->update([
            'payable_amount' => DB::raw('amount'),
        ]);

        $pending = DB::table('orders')
            ->join('gateway_connections', 'gateway_connections.id', '=', 'orders.gateway_id')
            ->where('orders.status', 'PENDING')
            ->where('gateway_connections.provider', 'bharatpe')
            ->orderBy('orders.id')
            ->get([
                'orders.id',
                'orders.gateway_id',
                'orders.amount',
                'gateway_connections.min_amount',
            ]);

        $used = [];
        foreach ($pending as $row) {
            $gatewayId = (int) $row->gateway_id;
            $used[$gatewayId] ??= [];
            $minPaise = 1;
            try {
                if ($row->min_amount !== null && $row->min_amount !== '') {
                    $minPaise = max(1, Money::paiseLoose($row->min_amount));
                }
            } catch (\InvalidArgumentException) {
                $minPaise = 1;
            }
            $paise = Money::paiseLoose($row->amount);
            while ($paise >= $minPaise && isset($used[$gatewayId][$paise])) {
                $paise--;
            }
            if ($paise < $minPaise) {
                $paise = Money::paiseLoose($row->amount);
            }
            $used[$gatewayId][$paise] = true;
            DB::table('orders')->where('id', $row->id)->update([
                'payable_amount' => Money::decimal($paise),
            ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('orders', 'payable_amount')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('payable_amount');
            });
        }
    }
};
