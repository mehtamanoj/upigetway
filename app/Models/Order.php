<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Order extends Model
{
    public $timestamps = false;
    protected $guarded = ['id'];
    protected $hidden = ['user_token'];
    protected $casts = ['amount' => 'decimal:2', 'payable_amount' => 'decimal:2', 'create_date' => 'datetime'];

    /** Amount the customer must pay on the QR. Falls back to the requested order amount. */
    public function payableAmount(): string
    {
        $payable = $this->payable_amount;
        if ($payable === null || $payable === '') {
            return Money::normalize($this->amount);
        }

        return Money::normalize($payable);
    }

    public function user() { return $this->belongsTo(User::class); }
    public function link() { return $this->hasOne(PaymentLink::class, 'order_record_id'); }
    public function gateway() { return $this->belongsTo(GatewayConnection::class, 'gateway_id'); }
    public function webhookDelivery() { return $this->hasOne(WebhookDelivery::class); }

    public function gatewayShare(): array
    {
        $report = Schema::hasTable('reports')
            ? DB::table('reports')->where('order_id', $this->order_id)->where('user_id', $this->user_id)->orderByDesc('id')->first()
            : null;
        $payerVpa = trim((string) ($report->vpa ?? ''));
        if ($payerVpa === '' || ! str_contains($payerVpa, '@')) {
            $payerVpa = '';
        }
        $additionalInfo = [];
        $rawInfo = $report->additional_info ?? null;
        if (is_string($rawInfo) && $rawInfo !== '') {
            $decoded = json_decode($rawInfo, true);
            if (is_array($decoded)) {
                $additionalInfo = $decoded;
            }
        } elseif (is_array($rawInfo)) {
            $additionalInfo = $rawInfo;
        }
        if ($payerVpa === '' && ! empty($additionalInfo['virtualPaymentAddr'])) {
            $payerVpa = trim((string) $additionalInfo['virtualPaymentAddr']);
        }
        $customerName = trim((string) ($report->user_name ?? ''));
        if ($customerName === '' && ! empty($additionalInfo['customerName'])) {
            $customerName = trim((string) $additionalInfo['customerName']);
        }

        return [
            'customerName' => $customerName !== '' ? $customerName : (string) ($this->customer_name ?? ''),
            // Customer / payer UPI only — never fall back to merchant payee_vpa.
            'virtualPaymentAddr' => $payerVpa,
            'collectionMode' => trim((string) ($report->paymentApp ?? $additionalInfo['collectionMode'] ?? '')) ?: (string) ($this->method ?? ''),
            'additionalInfo' => $additionalInfo,
        ];
    }

    /** Form fields posted to the merchant webhook, including the names shown on API Keys. */
    public function webhookPayload(): array
    {
        $share = $this->gatewayShare();
        $created = $this->create_date;
        $customerName = $share['customerName'] !== '' ? $share['customerName'] : (string) ($this->customer_name ?? '');
        $remark = trim((string) ($this->remark2 ?? ''));
        if ($remark === '') {
            $remark = (string) ($this->description ?? '');
        }

        return array_merge([
            'amount' => $this->amount,
            'client_txn_id' => $this->order_id,
            'createdAt' => $created ? $created->copy()->utc()->format('Y-m-d\TH:i:s.v\Z') : '',
            'customer_email' => (string) ($this->customer_email ?? ''),
            'customer_mobile' => $this->customer_mobile,
            'customer_name' => $customerName,
            'customer_vpa' => $share['virtualPaymentAddr'],
            'id' => $this->id,
            'order_id' => $this->order_id,
            'p_info' => $this->remark1,
            'redirect_url' => $this->redirect_url,
            'remark' => $remark,
            'remark1' => $this->remark1,
            'remark2' => $this->remark2,
            'status' => $this->status,
            'txnAt' => $created ? $created->format('Y-m-d') : '',
            'udf1' => (string) ($this->udf1 ?? ''),
            'udf2' => (string) ($this->udf2 ?? ''),
            'udf3' => (string) ($this->udf3 ?? ''),
            'upi_txn_id' => $this->utr,
            'utr' => $this->utr,
        ], $share);
    }
}
