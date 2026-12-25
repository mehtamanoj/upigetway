<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class Audit
{
    public static function record(string $action, string $details, ?int $userId = null): void
    {
        DB::table('audit_logs')->insert([
            'user_id' => $userId ?? auth()->id(), 'action' => $action,
            'details' => $details, 'created_at' => now(),
        ]);
    }
}
