<?php

namespace App\Support;

class UpiIntent
{
    /** Build a upi://pay query. Keep `@` in the payee VPA so UPI apps can resolve it. */
    public static function query(string $payeeVpa, array $params): string
    {
        $query = http_build_query($params, '', '&', PHP_QUERY_RFC3986);

        return 'pa='.$payeeVpa.($query !== '' ? '&'.$query : '');
    }
}
