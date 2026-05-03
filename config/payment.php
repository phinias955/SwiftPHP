<?php

return [

    // ── M-Pesa (Vodacom Tanzania) ──────────────────────────────────────────
    // Keys: https://openapiportal.m-pesa.com  |  Contact: mpesa.tz@vodacom.co.tz
    'mpesa' => [
        'base_url'              => $_ENV['MPESA_BASE_URL']              ?? 'https://openapi.m-pesa.com',
        'public_key'            => $_ENV['MPESA_PUBLIC_KEY']            ?? '',
        'api_key'               => $_ENV['MPESA_API_KEY']               ?? '',
        'service_provider_code' => $_ENV['MPESA_SERVICE_PROVIDER_CODE'] ?? '',
        'origin'                => $_ENV['MPESA_ORIGIN']                ?? '',
        'callback_url'          => $_ENV['MPESA_CALLBACK_URL']          ?? '',
    ],

    // ── Tigo Pesa ─────────────────────────────────────────────────────────
    // Keys: https://developer.tigo.co.tz  |  Contact: bpapi@tigo.co.tz
    'tigo' => [
        'base_url'     => $_ENV['TIGO_BASE_URL']     ?? 'https://secure.tigo.com/v1/tigo',
        'token_url'    => $_ENV['TIGO_TOKEN_URL']    ?? 'https://secure.tigo.com/v1/tigo/oauth/token',
        'username'     => $_ENV['TIGO_USERNAME']     ?? '',
        'password'     => $_ENV['TIGO_PASSWORD']     ?? '',
        'merchant_id'  => $_ENV['TIGO_MERCHANT_ID']  ?? '',
        'account'      => $_ENV['TIGO_ACCOUNT']      ?? '',
        'pin'          => $_ENV['TIGO_PIN']           ?? '',
        'callback_url' => $_ENV['TIGO_CALLBACK_URL'] ?? '',
    ],

    // ── Airtel Money Tanzania ──────────────────────────────────────────────
    // Keys: https://developers.airtel.africa  |  Contact: airtelmoney.tz@airtel.com
    'airtel' => [
        'base_url'      => $_ENV['AIRTEL_BASE_URL']      ?? 'https://openapi.airtel.africa',
        'client_id'     => $_ENV['AIRTEL_CLIENT_ID']     ?? '',
        'client_secret' => $_ENV['AIRTEL_CLIENT_SECRET'] ?? '',
        'callback_url'  => $_ENV['AIRTEL_CALLBACK_URL']  ?? '',
    ],

    // ── Halotel (Halopesa) ─────────────────────────────────────────────────
    // Contact: developer@halotel.co.tz
    'halotel' => [
        'base_url'      => $_ENV['HALOTEL_BASE_URL']      ?? 'https://halopesa.co.tz',
        'merchant_id'   => $_ENV['HALOTEL_MERCHANT_ID']   ?? '',
        'merchant_pass' => $_ENV['HALOTEL_MERCHANT_PASS'] ?? '',
        'callback_url'  => $_ENV['HALOTEL_CALLBACK_URL']  ?? '',
    ],

    // ── Selcom ─────────────────────────────────────────────────────────────
    // Keys: email info@selcom.net  |  Docs: https://developers.selcommobile.com
    'selcom' => [
        'base_url'     => $_ENV['SELCOM_BASE_URL']     ?? 'https://apigw.selcommobile.com',
        'api_key'      => $_ENV['SELCOM_API_KEY']      ?? '',
        'api_secret'   => $_ENV['SELCOM_API_SECRET']   ?? '',
        'vendor'       => $_ENV['SELCOM_VENDOR']       ?? '',
        'callback_url' => $_ENV['SELCOM_CALLBACK_URL'] ?? '',
        'cancel_url'   => $_ENV['SELCOM_CANCEL_URL']   ?? '',
        'redirect_url' => $_ENV['SELCOM_REDIRECT_URL'] ?? '',
    ],

    // ── AzamPay ────────────────────────────────────────────────────────────
    // Register: https://developers.azampay.co.tz/sandbox/registerapp
    'azampay' => [
        'sandbox'       => filter_var($_ENV['AZAMPAY_SANDBOX'] ?? true, FILTER_VALIDATE_BOOLEAN),
        'app_name'      => $_ENV['AZAMPAY_APP_NAME']      ?? '',
        'client_id'     => $_ENV['AZAMPAY_CLIENT_ID']     ?? '',
        'client_secret' => $_ENV['AZAMPAY_CLIENT_SECRET'] ?? '',
        'api_key'       => $_ENV['AZAMPAY_API_KEY']       ?? '',
        'callback_url'  => $_ENV['AZAMPAY_CALLBACK_URL']  ?? '',
    ],

    // ── CRDB Bank ──────────────────────────────────────────────────────────
    // Contact: developer@crdbbank.co.tz
    'crdb' => [
        'base_url'        => $_ENV['CRDB_BASE_URL']         ?? 'https://openbanking.crdbbank.co.tz',
        'token_url'       => $_ENV['CRDB_TOKEN_URL']        ?? 'https://openbanking.crdbbank.co.tz/oauth/token',
        'client_id'       => $_ENV['CRDB_CLIENT_ID']        ?? '',
        'client_secret'   => $_ENV['CRDB_CLIENT_SECRET']    ?? '',
        'merchant_account'=> $_ENV['CRDB_MERCHANT_ACCOUNT'] ?? '',
        'callback_url'    => $_ENV['CRDB_CALLBACK_URL']     ?? '',
    ],

    // ── NMB Bank ───────────────────────────────────────────────────────────
    // Contact: api@nmbbank.co.tz
    'nmb' => [
        'base_url'        => $_ENV['NMB_BASE_URL']         ?? 'https://api.nmbbank.co.tz',
        'token_url'       => $_ENV['NMB_TOKEN_URL']        ?? 'https://api.nmbbank.co.tz/oauth/token',
        'client_id'       => $_ENV['NMB_CLIENT_ID']        ?? '',
        'client_secret'   => $_ENV['NMB_CLIENT_SECRET']    ?? '',
        'merchant_id'     => $_ENV['NMB_MERCHANT_ID']      ?? '',
        'merchant_account'=> $_ENV['NMB_MERCHANT_ACCOUNT'] ?? '',
        'callback_url'    => $_ENV['NMB_CALLBACK_URL']     ?? '',
    ],

    // ── Stanbic Bank ───────────────────────────────────────────────────────
    // Contact: digitalbusiness.tz@stanbic.com
    'stanbic' => [
        'base_url'        => $_ENV['STANBIC_BASE_URL']         ?? 'https://api.stanbicbank.co.tz',
        'token_url'       => $_ENV['STANBIC_TOKEN_URL']        ?? 'https://api.stanbicbank.co.tz/oauth/token',
        'client_id'       => $_ENV['STANBIC_CLIENT_ID']        ?? '',
        'client_secret'   => $_ENV['STANBIC_CLIENT_SECRET']    ?? '',
        'merchant_account'=> $_ENV['STANBIC_MERCHANT_ACCOUNT'] ?? '',
        'callback_url'    => $_ENV['STANBIC_CALLBACK_URL']     ?? '',
    ],

    // ── DTB Bank (Diamond Trust Bank) ─────────────────────────────────────
    // Contact: dtb.tz@dtbafrica.com
    'dtb' => [
        'base_url'        => $_ENV['DTB_BASE_URL']         ?? 'https://api.dtbafrica.com/tz',
        'token_url'       => $_ENV['DTB_TOKEN_URL']        ?? 'https://api.dtbafrica.com/tz/oauth/token',
        'client_id'       => $_ENV['DTB_CLIENT_ID']        ?? '',
        'client_secret'   => $_ENV['DTB_CLIENT_SECRET']    ?? '',
        'merchant_account'=> $_ENV['DTB_MERCHANT_ACCOUNT'] ?? '',
        'callback_url'    => $_ENV['DTB_CALLBACK_URL']     ?? '',
    ],

];
