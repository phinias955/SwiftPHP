<?php

return [

    // ── M-Pesa (Vodacom Tanzania) ──────────────────────────────────────────
    'mpesa' => [
        'base_url'              => 'https://openapi.m-pesa.com',   // sandbox: https://sandbox.m-pesa.com
        'public_key'            => 'YOUR_MPESA_PUBLIC_KEY',
        'api_key'               => 'YOUR_MPESA_API_KEY',
        'service_provider_code' => 'YOUR_SERVICE_PROVIDER_CODE',
        'origin'                => 'YOUR_DOMAIN.COM',
        'callback_url'          => 'https://yourdomain.com/callback/mpesa',
    ],

    // ── Tigo Pesa ─────────────────────────────────────────────────────────
    'tigo' => [
        'base_url'     => 'https://secure.tigo.com/v1/tigo',
        'token_url'    => 'https://secure.tigo.com/v1/tigo/oauth/token',
        'username'     => 'YOUR_TIGO_USERNAME',
        'password'     => 'YOUR_TIGO_PASSWORD',
        'merchant_id'  => 'YOUR_MERCHANT_ID',
        'account'      => 'YOUR_MERCHANT_ACCOUNT',
        'pin'          => 'YOUR_MERCHANT_PIN',
        'callback_url' => 'https://yourdomain.com/callback/tigo',
    ],

    // ── Airtel Money Tanzania ──────────────────────────────────────────────
    'airtel' => [
        'base_url'      => 'https://openapi.airtel.africa',
        'client_id'     => 'YOUR_AIRTEL_CLIENT_ID',
        'client_secret' => 'YOUR_AIRTEL_CLIENT_SECRET',
        'callback_url'  => 'https://yourdomain.com/callback/airtel',
    ],

    // ── Halotel (Halopesa) ─────────────────────────────────────────────────
    'halotel' => [
        'base_url'      => 'https://halopesa.co.tz',
        'merchant_id'   => 'YOUR_HALOTEL_MERCHANT_ID',
        'merchant_pass' => 'YOUR_HALOTEL_MERCHANT_PASSWORD',
        'callback_url'  => 'https://yourdomain.com/callback/halotel',
    ],

    // ── Selcom ─────────────────────────────────────────────────────────────
    // Get keys: email info@selcom.net | Docs: https://developers.selcommobile.com
    'selcom' => [
        'base_url'      => 'https://apigw.selcommobile.com', // sandbox: https://apigw.selcommobile.com/v1/sandbox
        'api_key'       => 'YOUR_SELCOM_API_KEY',
        'api_secret'    => 'YOUR_SELCOM_API_SECRET',
        'vendor'        => 'YOUR_VENDOR_CODE',
        'callback_url'  => 'https://yourdomain.com/callback/selcom',
        'cancel_url'    => 'https://yourdomain.com/payment/cancelled',
        'redirect_url'  => 'https://yourdomain.com/payment/success',
    ],

    // ── AzamPay ────────────────────────────────────────────────────────────
    // Register: https://developers.azampay.co.tz/sandbox/registerapp
    'azampay' => [
        'sandbox'       => true, // set false for production
        'app_name'      => 'YOUR_APP_NAME',
        'client_id'     => 'YOUR_AZAMPAY_CLIENT_ID',
        'client_secret' => 'YOUR_AZAMPAY_CLIENT_SECRET',
        'api_key'       => 'YOUR_AZAMPAY_API_KEY',
        'callback_url'  => 'https://yourdomain.com/callback/azampay',
    ],

    // ── CRDB Bank ──────────────────────────────────────────────────────────
    // Contact: developer@crdbbank.co.tz
    'crdb' => [
        'base_url'        => 'https://openbanking.crdbbank.co.tz',
        'token_url'       => 'https://openbanking.crdbbank.co.tz/oauth/token',
        'client_id'       => 'YOUR_CRDB_CLIENT_ID',
        'client_secret'   => 'YOUR_CRDB_CLIENT_SECRET',
        'merchant_account'=> 'YOUR_CRDB_MERCHANT_ACCOUNT',
        'callback_url'    => 'https://yourdomain.com/callback/crdb',
    ],

    // ── NMB Bank ───────────────────────────────────────────────────────────
    // Contact: api@nmbbank.co.tz
    'nmb' => [
        'base_url'        => 'https://api.nmbbank.co.tz',
        'token_url'       => 'https://api.nmbbank.co.tz/oauth/token',
        'client_id'       => 'YOUR_NMB_CLIENT_ID',
        'client_secret'   => 'YOUR_NMB_CLIENT_SECRET',
        'merchant_id'     => 'YOUR_NMB_MERCHANT_ID',
        'merchant_account'=> 'YOUR_NMB_MERCHANT_ACCOUNT',
        'callback_url'    => 'https://yourdomain.com/callback/nmb',
    ],

    // ── Stanbic Bank ───────────────────────────────────────────────────────
    // Contact: digitalbusiness.tz@stanbic.com
    'stanbic' => [
        'base_url'        => 'https://api.stanbicbank.co.tz',
        'token_url'       => 'https://api.stanbicbank.co.tz/oauth/token',
        'client_id'       => 'YOUR_STANBIC_CLIENT_ID',
        'client_secret'   => 'YOUR_STANBIC_CLIENT_SECRET',
        'merchant_account'=> 'YOUR_STANBIC_MERCHANT_ACCOUNT',
        'callback_url'    => 'https://yourdomain.com/callback/stanbic',
    ],

    // ── DTB Bank (Diamond Trust Bank) ─────────────────────────────────────
    // Contact: dtb.tz@dtbafrica.com
    'dtb' => [
        'base_url'        => 'https://api.dtbafrica.com/tz',
        'token_url'       => 'https://api.dtbafrica.com/tz/oauth/token',
        'client_id'       => 'YOUR_DTB_CLIENT_ID',
        'client_secret'   => 'YOUR_DTB_CLIENT_SECRET',
        'merchant_account'=> 'YOUR_DTB_MERCHANT_ACCOUNT',
        'callback_url'    => 'https://yourdomain.com/callback/dtb',
    ],

];
