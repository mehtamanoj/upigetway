<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GooglePayService
{
    /** Parse the Axis Bank credit SMS used by the old Google Pay listener. */
    public function parse(string $message): array
    {
        $text = trim($message);
        $matched = preg_match(
            '/INR\s*([0-9]+(?:\.[0-9]{1,2})?)\s+has been received from\s+(.*?)\s+by\s+(.*?)\s+on\s+.*?\s+at\s+.*?\s+IST with ID\s+(\d{12}).*?Axis Bank/is',
            $text,
            $parts
        );
        if (! $matched) {
            foreach (['INR', 'has been received from', 'by', 'on', 'at', 'IST with ID', 'Axis Bank'] as $keyword) {
                if (! str_contains($text, $keyword)) {
                    throw ValidationException::withMessages(['message' => 'Invalid payment notification format.']);
                }
            }
            preg_match('/INR\s*([0-9.]+)/', $text, $amountMatch);
            preg_match('/from\s+(.*?)\s+by/i', $text, $nameMatch);
            preg_match('/by\s+(.*?)\s+on/i', $text, $companyMatch);
            preg_match('/with ID\s+(\d{12})/', $text, $utrMatch);
            $parts = [
                1 => $amountMatch[1] ?? '',
                2 => $nameMatch[1] ?? '',
                3 => $companyMatch[1] ?? '',
                4 => $utrMatch[1] ?? '',
            ];
        }

        try {
            $amount = Money::decimal(Money::paise((string) $parts[1]));
        } catch (\InvalidArgumentException) {
            throw ValidationException::withMessages(['message' => 'Invalid amount.']);
        }
        $utr = (string) ($parts[4] ?? '');
        if (! preg_match('/^\d{12}$/D', $utr)) {
            throw ValidationException::withMessages(['message' => 'Invalid UTR in payment notification.']);
        }

        return [
            'amount' => $amount,
            'customer_name' => trim((string) ($parts[2] ?? '')),
            'company_name' => trim((string) ($parts[3] ?? '')),
            'utr' => $utr,
        ];
    }

    public function record(User $user, array $payment): bool
    {
        $inserted = false;
        DB::transaction(function () use ($user, $payment, &$inserted) {
            DB::table('users')->where('id', $user->id)->lockForUpdate()->first();
            if (DB::table('googlepay_transactions')->where('user_id', $user->id)->where('utr', $payment['utr'])->exists()) {
                return;
            }
            DB::table('googlepay_transactions')->insert([
                'user_id' => $user->id,
                'user_token' => $user->user_token,
                'amount' => $payment['amount'],
                'customer_name' => $payment['customer_name'],
                'company_name' => $payment['company_name'],
                'utr' => $payment['utr'],
                'date' => now()->toDateString(),
                'paymentTimestamp' => time(),
            ]);
            $inserted = true;
        });

        return $inserted;
    }

    /**
     * Match a stored Google Pay credit.
     * With a UTR, that reference must match. Without one, confirm only when exactly one unused credit fits the QR amount.
     */
    public function match(Order $order, ?string $submittedUtr = null): ?array
    {
        $submittedUtr = $submittedUtr !== null ? trim($submittedUtr) : '';
        if ($submittedUtr !== '' && ! preg_match('/^\d{12}$/D', $submittedUtr)) {
            return null;
        }

        $since = ($order->create_date?->getTimestamp() ?? time()) - 60;
        $rows = DB::table('googlepay_transactions')
            ->where('user_id', $order->user_id)
            ->where('paymentTimestamp', '>=', $since)
            ->when($submittedUtr !== '', fn ($query) => $query->where('utr', $submittedUtr))
            ->orderBy('id')
            ->get();

        $candidates = [];
        foreach ($rows as $row) {
            $utr = trim((string) ($row->utr ?? ''));
            if ($utr === '') {
                continue;
            }
            try {
                if (Money::paiseLoose($row->amount ?? null) !== Money::paiseLoose($order->payableAmount())) {
                    continue;
                }
            } catch (\InvalidArgumentException) {
                continue;
            }
            if (Order::query()->where('utr', $utr)->exists() || DB::table('payment_receipts')->where('utr', $utr)->exists()) {
                continue;
            }
            $candidates[] = $row;
        }

        if ($candidates === []) {
            return null;
        }
        if ($submittedUtr === '' && count($candidates) !== 1) {
            return null;
        }

        $row = $candidates[0];

        return [
            'utr' => (string) $row->utr,
            'amount' => $row->amount,
            'name' => $row->customer_name,
            'transactionId' => $row->utr,
            'collectionMode' => 'Google Pay',
        ];
    }

    public function recent(User $user)
    {
        return DB::table('googlepay_transactions')
            ->where('user_id', $user->id)
            ->latest('id')
            ->limit(100)
            ->get(['amount', 'utr', 'customer_name', 'date', 'paymentTimestamp']);
    }
}
