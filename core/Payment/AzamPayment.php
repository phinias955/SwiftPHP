<?php

namespace Core\Payment;

/**
 * AzamPay Payment Gateway
 * Covers: Mobile Money (MNO), Bank Checkout, Payment Link, Transaction Status
 * Auth: OAuth2 Bearer Token + X-API-KEY header
 * Sandbox:    https://sandbox.azampay.co.tz
 * Production: https://checkout.azampay.co.tz
 * Auth URLs:
 *   Sandbox:    https://authenticator-sandbox.azampay.co.tz
 *   Production: https://authenticator.azampay.co.tz
 * Developer Portal: https://developers.azampay.co.tz/sandbox/registerapp
 */
class AzamPayment
{
    private string $checkoutUrl;
    private string $authUrl;
    private string $clientId;
    private string $clientSecret;
    private string $appName;
    private string $apiKey;
    private ?string $accessToken = null;

    public function __construct()
    {
        $cfg = require ROOT_PATH . '/config/payment.php';
        $az  = $cfg['azampay'];

        $sandbox            = $az['sandbox'] ?? true;
        $this->checkoutUrl  = $sandbox ? 'https://sandbox.azampay.co.tz'              : 'https://checkout.azampay.co.tz';
        $this->authUrl      = $sandbox ? 'https://authenticator-sandbox.azampay.co.tz': 'https://authenticator.azampay.co.tz';
        $this->clientId     = $az['client_id'];
        $this->clientSecret = $az['client_secret'];
        $this->appName      = $az['app_name'];
        $this->apiKey       = $az['api_key'];
    }

    // ══════════════════════════════════════════════════════════════════════════
    //  MOBILE CHECKOUT — Push to any MNO wallet (M-Pesa, Tigo, Airtel, Halo)
    // ══════════════════════════════════════════════════════════════════════════

    /**
     * @param string $phone      Customer phone e.g. 0712345678
     * @param float  $amount     Amount in TZS
     * @param string $externalId Your unique transaction reference
     * @param string $provider   Mpesa | Tigo | Airtel | Halopesa | Azampesa (auto-detected if empty)
     */
    public function mobileCheckout(string $phone, float $amount, string $externalId, string $provider = ''): array
    {
        if (empty($provider)) {
            $provider = $this->detectProvider($phone);
        }

        $token = $this->getToken();

        $payload = [
            'accountNumber' => $this->formatPhone($phone),
            'amount'        => (string) (int) $amount,
            'currency'      => 'TZS',
            'externalId'    => $externalId,
            'provider'      => $provider,
        ];

        return $this->post('/azampay/mno/checkout', $payload, $token);
    }

    // ══════════════════════════════════════════════════════════════════════════
    //  BANK CHECKOUT — CRDB, NMB, and other banks via OTP
    // ══════════════════════════════════════════════════════════════════════════

    /**
     * @param string $bankProvider  CRDB | NMB
     * @param string $accountNumber Bank account number
     * @param string $mobileNumber  Customer's mobile number (for OTP)
     * @param string $otp           OTP sent to customer's mobile
     */
    public function bankCheckout(string $bankProvider, string $accountNumber, string $mobileNumber, string $otp, float $amount, string $externalId, string $merchantName = ''): array
    {
        $token = $this->getToken();

        $payload = [
            'amount'                => (string) (int) $amount,
            'currencyCode'          => 'TZS',
            'merchantAccountNumber' => $accountNumber,
            'merchantMobileNumber'  => $this->formatPhone($mobileNumber),
            'merchantName'          => $merchantName ?: $this->appName,
            'otp'                   => $otp,
            'provider'              => strtoupper($bankProvider), // CRDB | NMB
            'referenceId'           => $externalId,
        ];

        return $this->post('/azampay/bank/checkout', $payload, $token);
    }

    // ══════════════════════════════════════════════════════════════════════════
    //  PAYMENT LINK — Generate a hosted payment URL to share with customers
    // ══════════════════════════════════════════════════════════════════════════

    public function generatePaymentLink(float $amount, string $externalId, string $provider = 'Mpesa'): array
    {
        $token = $this->getToken();

        $payload = [
            'amount'     => (string) (int) $amount,
            'externalId' => $externalId,
            'provider'   => $provider,
            'currency'   => 'TZS',
        ];

        return $this->post('/azampay/payment-link', $payload, $token);
    }

    // ══════════════════════════════════════════════════════════════════════════
    //  TRANSACTION STATUS
    // ══════════════════════════════════════════════════════════════════════════

    public function transactionStatus(string $externalId, string $provider = 'Mpesa'): array
    {
        $token = $this->getToken();
        return $this->post('/azampay/transaction/status', [
            'externalId' => $externalId,
            'provider'   => $provider,
        ], $token);
    }

    // ══════════════════════════════════════════════════════════════════════════
    //  CALLBACK HANDLER
    // ══════════════════════════════════════════════════════════════════════════

    public function handleCallback(): array
    {
        $body = file_get_contents('php://input');
        $data = json_decode($body, true) ?? [];

        $log = STORAGE_PATH . '/logs/azampay_' . date('Y-m-d') . '.log';
        file_put_contents($log, date('Y-m-d H:i:s') . ' ' . json_encode($data) . PHP_EOL, FILE_APPEND);

        return $data;
    }

    // ══════════════════════════════════════════════════════════════════════════
    //  OAUTH2 TOKEN — Step 1 of every request
    // ══════════════════════════════════════════════════════════════════════════

    private function getToken(): string
    {
        if ($this->accessToken) return $this->accessToken;

        $response = $this->curlPost($this->authUrl . '/AppRegistration/GenerateToken', [
            'appName'      => $this->appName,
            'clientId'     => $this->clientId,
            'clientSecret' => $this->clientSecret,
        ], []);

        $this->accessToken = $response['data']['accessToken'] ?? '';
        return $this->accessToken;
    }

    // ══════════════════════════════════════════════════════════════════════════
    //  HTTP HELPERS
    // ══════════════════════════════════════════════════════════════════════════

    private function post(string $path, array $payload, string $token): array
    {
        return $this->curlPost($this->checkoutUrl . $path, $payload, [
            "Authorization: Bearer $token",
            "X-API-KEY: {$this->apiKey}",
        ]);
    }

    private function curlPost(string $url, array $data, array $extraHeaders): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($data),
            CURLOPT_HTTPHEADER     => array_merge([
                'Content-Type: application/json',
                'Accept: application/json',
            ], $extraHeaders),
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        $response = curl_exec($ch);
        $error    = curl_error($ch);
        curl_close($ch);

        if ($error) return ['error' => $error];
        return json_decode($response, true) ?? ['raw' => $response];
    }

    // ══════════════════════════════════════════════════════════════════════════
    //  HELPERS
    // ══════════════════════════════════════════════════════════════════════════

    private function detectProvider(string $phone): string
    {
        $phone = preg_replace('/\D/', '', $phone);
        // Normalise E.164 (255XXXXXXXXX) to local 07X format
        if (strlen($phone) === 12 && str_starts_with($phone, '255')) {
            $phone = '0' . substr($phone, 3);
        }
        $pre = substr($phone, 0, 3);

        return match(true) {
            in_array($pre, ['074','075','076']) => 'Mpesa',
            in_array($pre, ['071','065','067']) => 'Tigo',
            in_array($pre, ['068','069','078']) => 'Airtel',
            in_array($pre, ['061','062'])       => 'Halopesa',
            default                             => 'Mpesa',
        };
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
