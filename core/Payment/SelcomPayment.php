<?php

namespace Core\Payment;

/**
 * Selcom Payment Gateway
 * Covers: Wallet Pull (USSD Push), Card Payments, QR/Till, Utility Payments
 * Auth: HMAC-SHA256 digest signing on every request
 * Docs: https://developers.selcommobile.com
 * Contact: info@selcom.net to get API keys
 */
class SelcomPayment
{
    private string $baseUrl;
    private string $apiKey;
    private string $apiSecret;
    private string $vendor;
    private string $callbackUrl;
    private string $cancelUrl;
    private string $redirectUrl;

    public function __construct()
    {
        $cfg               = require ROOT_PATH . '/config/payment.php';
        $this->baseUrl     = $cfg['selcom']['base_url'];
        $this->apiKey      = $cfg['selcom']['api_key'];
        $this->apiSecret   = $cfg['selcom']['api_secret'];
        $this->vendor      = $cfg['selcom']['vendor'];
        $this->callbackUrl = $cfg['selcom']['callback_url'];
        $this->cancelUrl   = $cfg['selcom']['cancel_url'];
        $this->redirectUrl = $cfg['selcom']['redirect_url'];
    }

    // ══════════════════════════════════════════════════════════════════════════
    //  WALLET PULL — Push USSD to customer's phone (all mobile wallets + banks)
    // ══════════════════════════════════════════════════════════════════════════

    /**
     * Initiate a USSD push payment to the customer's mobile wallet.
     * Supports: M-Pesa, Tigo Pesa, Airtel Money, Halopesa, and 35+ banks.
     *
     * @param string $phone     Phone number e.g. 0712345678
     * @param float  $amount    Amount in TZS
     * @param string $transId   Your unique transaction ID
     */
    public function walletPull(string $phone, float $amount, string $transId): array
    {
        $phone = $this->formatPhone($phone);

        $payload = [
            'transid'  => $transId,
            'amount'   => (string) $amount,
            'msisdn'   => $phone,
            'vendor'   => $this->vendor,
            'pin'      => '', // not required for wallet pull
        ];

        return $this->request('POST', '/v1/utilitypayment/process', $payload,
            array_keys($payload));
    }

    // ══════════════════════════════════════════════════════════════════════════
    //  CARD PAYMENT — Online card checkout (Visa/Mastercard)
    // ══════════════════════════════════════════════════════════════════════════

    /**
     * Create a card payment order — returns a checkout URL to redirect user to.
     */
    public function createCardOrder(string $transId, float $amount, string $phone, array $buyer): array
    {
        $payload = [
            'transid'      => $transId,
            'amount'       => (string) (int) $amount,
            'currency'     => 'TZS',
            'msisdn'       => $this->formatPhone($phone),
            'email'        => $buyer['email'] ?? '',
            'firstname'    => $buyer['first_name'] ?? '',
            'lastname'     => $buyer['last_name'] ?? '',
            'address'      => $buyer['address'] ?? 'Dar es Salaam',
            'city'         => $buyer['city'] ?? 'Dar es Salaam',
            'country'      => 'TZ',
            'postcode'     => $buyer['postcode'] ?? '00255',
            'no_of_items'  => '1',
            'buyer_uuid'   => md5($phone . $transId),
            'cancel_url'   => $this->cancelUrl,
            'callback_url' => $this->callbackUrl,
            'redirect_url' => $this->redirectUrl,
            'billing_type' => 'CARD',
        ];

        return $this->request('POST', '/v1/checkout/create-order', $payload,
            ['transid', 'amount', 'currency', 'buyer_uuid', 'msisdn']);
    }

    /**
     * After createCardOrder, get the card checkout URL to redirect the customer.
     */
    public function getCardOrderUrl(string $transId): array
    {
        return $this->request('GET', '/v1/checkout/card-checkout-url', ['transid' => $transId],
            ['transid']);
    }

    // ══════════════════════════════════════════════════════════════════════════
    //  TRANSACTION STATUS
    // ══════════════════════════════════════════════════════════════════════════

    public function queryStatus(string $transId): array
    {
        return $this->request('GET', '/v1/checkout/order-status', ['transid' => $transId],
            ['transid']);
    }

    // ══════════════════════════════════════════════════════════════════════════
    //  UTILITY PAYMENT — LUKU, TV, Water, Insurance
    // ══════════════════════════════════════════════════════════════════════════

    /**
     * @param string $utilityCode  e.g. 'LUKU' for TANESCO electricity
     * @param string $utilityRef   Customer's meter/reference number
     */
    public function utilityPayment(string $transId, string $utilityCode, string $utilityRef, float $amount, string $phone): array
    {
        $payload = [
            'transid'     => $transId,
            'utilitycode' => $utilityCode,
            'utilityref'  => $utilityRef,
            'amount'      => (string) (int) $amount,
            'vendor'      => $this->vendor,
            'pin'         => '',
            'msisdn'      => $this->formatPhone($phone),
        ];

        return $this->request('POST', '/v1/utilitypayment/process', $payload,
            array_keys($payload));
    }

    // ══════════════════════════════════════════════════════════════════════════
    //  CALLBACK HANDLER
    // ══════════════════════════════════════════════════════════════════════════

    public function handleCallback(): array
    {
        $body = file_get_contents('php://input');
        $data = json_decode($body, true) ?? $_POST;

        // Log callback
        $log = STORAGE_PATH . '/logs/selcom_' . date('Y-m-d') . '.log';
        file_put_contents($log, date('Y-m-d H:i:s') . ' ' . json_encode($data) . PHP_EOL, FILE_APPEND);

        return $data;
    }

    // ══════════════════════════════════════════════════════════════════════════
    //  SELCOM HMAC-SHA256 AUTHENTICATION
    //  Docs: https://developers.selcommobile.com → Authentication
    // ══════════════════════════════════════════════════════════════════════════

    private function request(string $method, string $path, array $payload, array $signedFields = []): array
    {
        $timestamp = date('Y-m-d\TH:i:sP'); // e.g. 2025-01-01T10:00:00+03:00

        // Build digest: HMAC-SHA256 of signed field values joined by '&'
        $signedValues = [];
        foreach ($signedFields as $field) {
            $signedValues[] = $payload[$field] ?? '';
        }
        $digestString = implode('&', $signedValues);
        $digest       = base64_encode(hash_hmac('sha256', $digestString, $this->apiSecret, true));

        $headers = [
            'Content-Type: application/json',
            'Accept: application/json',
            "Authorization: SELCOM {$this->apiKey}",
            'Digest-Method: HS256',
            "Digest: $digest",
            "Timestamp: $timestamp",
            'Signed-Fields: ' . implode(',', $signedFields),
        ];

        $url = rtrim($this->baseUrl, '/') . $path;
        $ch  = curl_init();

        if ($method === 'GET') {
            if (!empty($payload)) {
                $url .= '?' . http_build_query($payload);
            }
            curl_setopt($ch, CURLOPT_HTTPGET, true);
        } else {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        }

        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        $response = curl_exec($ch);
        $error    = curl_error($ch);
        curl_close($ch);

        if ($error) return ['error' => $error];
        return json_decode($response, true) ?? ['raw' => $response];
    }

    private function formatPhone(string $phone): string
    {
        $phone = preg_replace('/\D/', '', $phone);
        if (str_starts_with($phone, '0')) {
            $phone = '255' . substr($phone, 1);
        }
        if (!str_starts_with($phone, '255')) {
            $phone = '255' . $phone;
        }
        return $phone;
    }
}
