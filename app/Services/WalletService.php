<?php
namespace App\Services;

use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WalletService
{
    // Call inside a transaction after locking the user row.
    public function change(User $user, int $paise, string $description, string $reference): void
    {
        $balance = Money::paise($user->wallet) + $paise;
        if ($balance < 0) throw ValidationException::withMessages(['amount' => 'Insufficient wallet balance.']);
        if ($balance > 999999999999) throw ValidationException::withMessages(['amount' => 'Wallet balance limit exceeded.']);
        DB::table('wallet_entries')->insert(['user_id' => $user->id, 'amount' => Money::decimal($paise), 'description' => $description, 'reference' => $reference, 'created_at' => now()]);
        $user->update(['wallet' => Money::decimal($balance)]);
    }
}
