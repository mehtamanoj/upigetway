<?php

return [
    'providers' => [
        'upi' => 'Direct UPI', 'paytm' => 'Paytm Auto Business', 'phonepe' => 'PhonePe',
        'hdfc' => 'HDFC', 'bharatpe' => 'BharatPe Auto', 'googlepay' => 'Google Pay',
        'freecharge' => 'Freecharge', 'sbi' => 'SBI', 'mobikwik' => 'MobiKwik',
    ],
    'automatic_verification' => ['paytm', 'phonepe', 'hdfc', 'bharatpe', 'googlepay', 'freecharge', 'sbi', 'mobikwik'],
    'freecharge_url' => env('FREECHARGE_API_URL', 'https://miniapi.in/api/fc'),
    'hdfc_qr_url' => env('HDFC_QR_URL', 'https://imbx.in/secret/hdfc_qr'),
    'paytm_status_url' => 'https://securegw.paytm.in/order/status',
    'callback_hosts' => array_values(array_filter(array_map('trim', explode(',', env('PAYMENT_CALLBACK_HOSTS', ''))))),
    'minimum_payout' => 500,
    'telegram_bot_token' => env('TELEGRAM_BOT_TOKEN'),
    'payout_url' => env('PAYOUT_URL', 'https://pay.sunpayonline.xyz/pay/transfer'),
    'payout_mch_id' => env('PAYOUT_MCH_ID'),
    'payout_key' => env('PAYOUT_KEY'),
];
