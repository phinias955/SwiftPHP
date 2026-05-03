<?php

namespace Core\Payment;

/**
 * SwiftPHP Tanzania Payment Gateway
 * Supports: M-Pesa (Vodacom TZ), Tigo Pesa, Airtel Money TZ, Halotel
 */
class TanzaniaPayment
{
    private array $config;

    public function __construct()
    {
        $this->config = require ROOT_PATH . '/config/payment.php';
    }

    // ══════════════════════════════════════════════════════════════════════════
    //  M-PESA (Vodacom Tanzania)
    // ══════════════════════════════════════════════════════════════════════════

    public function mpesaPush(string $phone, float $amount, string $reference): array
    {
        $cfg   = $this->config['mpesa'];
        $phone = $this->formatTZPhone($phone);

        $token = $this->mpesaToken($cfg);

        $payload = [
            'input_Amount'                => $amount,
            'input_Country'               => 'TZN',
            'input_Currency'              => 'TZS',
            'input_CustomerMSISDN'        => $phone,
            'input_ServiceProviderCode'   => $cfg['service_provider_code'],
            'input_ThirdPartyConversationID' => $reference,
            'input_TransactionReference'  => $reference,
            'input_PurchasedItemsDesc'    => 'Payment via SwiftPHP',
        ];

        return $this->curlPost(
            $cfg['base_url'] . '/ipg/v2x/c2bPayment/singleStage/',
            $payload,
            ["Authorization: Bearer $token", "Origin: $cfg[origin]"]
        );
    }

    private function mpesaToken(array $cfg): string
    {
        // Vodacom M-Pesa requires the API key RSA-PKCS1 encrypted with their public certificate
        $pubKey = "-----BEGIN PUBLIC KEY-----\n" .
                  chunk_split($cfg['public_key'], 60, "\n") .
                  "-----END PUBLIC KEY-----";
        openssl_public_encrypt($cfg['api_key'], $encrypted, $pubKey, OPENSSL_PKCS1_PADDING);
        $credentials = base64_encode($encrypted);

        $response = $this->curlPost(
            $cfg['base_url'] . '/ipg/v2x/getSession/',
            [],
            ["Authorization: Basic $credentials", "Origin: {$cfg['origin']}"]
        );
        return $response['output_SessionID'] ?? '';
    }

    // ══════════════════════════════════════════════════════════════════════════
    //  TIGO PESA
    // ══════════════════════════════════════════════════════════════════════════

    public function tigoPush(string $phone, float $amount, string $reference): array
    {
        $cfg   = $this->config['tigo'];
        $phone = $this->formatTZPhone($phone);

        // Step 1: Get token
        $tokenResponse = $this->curlPost($cfg['token_url'], [
            'username'      => $cfg['username'],
            'password'      => $cfg['password'],
            'grant_type'    => 'password',
        ]);
        $token = $tokenResponse['access_token'] ?? '';

        // Step 2: Push payment request
        $payload = [
            'MasterMerchant' => [
                'account'  => $cfg['account'],
                'id'       => $cfg['merchant_id'],
                'pin'      => $cfg['pin'],
            ],
            'Merchant'     => null,
            'Subscriber'   => [
                'account'  => $phone,
                'country'  => 'TZ',
                'firstName'=> '',
                'lastName' => '',
            ],
            'redirectUri'  => $cfg['callback_url'],
            'callbackUri'  => $cfg['callback_url'],
            'language'     => 'EN',
            'terminalId'   => '',
            'accessToken'  => '',
            'amount'       => $amount,
            'countryCode'  => 'TZ',
            'currencyCode' => 'TZS',
            'remarks'      => $reference,
            'tax'          => 0,
            'fee'          => 0,
        ];

        return $this->curlPost(
            $cfg['base_url'] . '/payment/process',
            $payload,
            ["Authorization: Bearer $token"]
        );
    }

    // ══════════════════════════════════════════════════════════════════════════
    //  AIRTEL MONEY TANZANIA
    // ══════════════════════════════════════════════════════════════════════════

    public function airtelPush(string $phone, float $amount, string $reference): array
    {
        $cfg   = $this->config['airtel'];
        $phone = $this->formatTZPhone($phone);

        // Get token
        $tokenResponse = $this->curlPost($cfg['base_url'] . '/auth/oauth2/token', [
            'client_id'     => $cfg['client_id'],
            'client_secret' => $cfg['client_secret'],
            'grant_type'    => 'client_credentials',
        ]);
        $token = $tokenResponse['access_token'] ?? '';

        $payload = [
            'reference' => $reference,
            'subscriber'=> [
                'country' => 'TZ',
                'currency'=> 'TZS',
                'msisdn'  => $phone,
            ],
            'transaction' => [
                'amount'  => $amount,
                'country' => 'TZ',
                'currency'=> 'TZS',
                'id'      => $reference,
            ],
        ];

        return $this->curlPost(
            $cfg['base_url'] . '/merchant/v1/payments/',
            $payload,
            [
                "Authorization: Bearer $token",
                "X-Country: TZ",
                "X-Currency: TZS",
            ]
        );
    }

    // ══════════════════════════════════════════════════════════════════════════
    //  HALOTEL (Halopesa)
    // ══════════════════════════════════════════════════════════════════════════

    public function halopesaPush(string $phone, float $amount, string $reference): array
    {
        $cfg   = $this->config['halotel'];
        $phone = $this->formatTZPhone($phone);

        $payload = [
            'pgMerchantId'   => $cfg['merchant_id'],
            'pgMerchantPass' => $cfg['merchant_pass'],
            'pgCurrency'     => 'TZS',
            'pgAmount'       => $amount,
            'pgCustomerTel'  => $phone,
            'pgCustomerEmail'=> '',
            'pgOrderId'      => $reference,
            'pgDescription'  => 'SwiftPHP Payment',
            'pgReturnUrl'    => $cfg['callback_url'],
        ];

        return $this->curlPost($cfg['base_url'] . '/api/push', $payload);
    }

    // ══════════════════════════════════════════════════════════════════════════
    //  UNIFIED PAY — auto-detect provider from phone number
    // ══════════════════════════════════════════════════════════════════════════

    public function pay(string $phone, float $amount, string $reference): array
    {
        $provider = $this->detectProvider($phone);

        return match ($provider) {
            'mpesa'    => $this->mpesaPush($phone, $amount, $reference),
            'tigo'     => $this->tigoPush($phone, $amount, $reference),
            'airtel'   => $this->airtelPush($phone, $amount, $reference),
            'halotel'  => $this->halopesaPush($phone, $amount, $reference),
            default    => ['error' => 'Unsupported network for number: ' . $phone],
        };
    }

    private function detectProvider(string $phone): string
    {
        $phone = preg_replace('/\D/', '', $phone);
        // Normalise E.164 (255XXXXXXXXX or +255XXXXXXXXX) to local 07X format
        if (strlen($phone) === 12 && str_starts_with($phone, '255')) {
            $phone = '0' . substr($phone, 3);
        }
        $prefix = substr($phone, 0, 3);

        $map = [
            '074' => 'mpesa', '075' => 'mpesa', '076' => 'mpesa',
            '071' => 'tigo',  '065' => 'tigo',  '067' => 'tigo',
            '068' => 'airtel','069' => 'airtel','078' => 'airtel',
            '062' => 'halotel','061' => 'halotel',
        ];

        return $map[$prefix] ?? 'unknown';
    }

    // ══════════════════════════════════════════════════════════════════════════
    //  CALLBACK HANDLER
    // ══════════════════════════════════════════════════════════════════════════

    public function handleCallback(): array
    {
        $body = file_get_contents('php://input');
        $data = json_decode($body, true) ?? $_POST;

        // Log callback
        $log = STORAGE_PATH . '/logs/payments_' . date('Y-m-d') . '.log';
        file_put_contents($log, date('Y-m-d H:i:s') . ' ' . json_encode($data) . PHP_EOL, FILE_APPEND);

        return $data;
    }

    // ══════════════════════════════════════════════════════════════════════════
    //  HELPERS
    // ══════════════════════════════════════════════════════════════════════════

    private function formatTZPhone(string $phone): string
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

    private function curlPost(string $url, array $data, array $headers = []): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($data),
            CURLOPT_HTTPHEADER     => array_merge([
                'Content-Type: application/json',
                'Accept: application/json',
            ], $headers),
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        $response = curl_exec($ch);
        $error    = curl_error($ch);
        curl_close($ch);

        if ($error) {
            return ['error' => $error];
        }

        return json_decode($response, true) ?? ['raw' => $response];
    }
}
