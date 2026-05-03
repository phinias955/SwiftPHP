<?php

namespace Core\Payment;

/**
 * Tanzania Bank Payment Gateway
 * Supports: CRDB Bank, NMB Bank, Standard Chartered, Stanbic, DTB
 *
 * NOTE: Each bank has its own API program:
 * - CRDB:    contact developer@crdbbank.co.tz
 * - NMB:     contact api@nmbbank.co.tz
 * - Stanbic: contact digitalbusiness.tz@stanbic.com
 * - DTB:     contact dtb.tz@dtbafrica.com
 *
 * All use OAuth2 (client_credentials) + REST APIs.
 * This class provides a unified interface for all of them.
 */
class BankPayment
{
    private array $config;

    public function __construct()
    {
        $this->config = require ROOT_PATH . '/config/payment.php';
    }

    // ══════════════════════════════════════════════════════════════════════════
    //  CRDB BANK — Tanzania's largest bank
    // ══════════════════════════════════════════════════════════════════════════

    /**
     * CRDB Pay: Push payment request (customer confirms on CRDB mobile app or USSD).
     */
    public function crdbPush(string $accountNumber, float $amount, string $reference, string $description = 'Payment'): array
    {
        $cfg   = $this->config['crdb'];
        $token = $this->oauth2Token($cfg['token_url'], $cfg['client_id'], $cfg['client_secret']);

        $payload = [
            'DebtorAccount'   => $accountNumber,
            'Amount'          => [
                'Amount'   => $amount,
                'Currency' => 'TZS',
            ],
            'CreditorAccount' => $cfg['merchant_account'],
            'RemittanceInfo'  => $description,
            'EndToEndId'      => $reference,
            'CallBackUrl'     => $cfg['callback_url'],
        ];

        return $this->post(
            $cfg['base_url'] . '/api/v1/payments/initiate',
            $payload,
            ["Authorization: Bearer $token"]
        );
    }

    /**
     * CRDB: Check transaction status.
     */
    public function crdbStatus(string $reference): array
    {
        $cfg   = $this->config['crdb'];
        $token = $this->oauth2Token($cfg['token_url'], $cfg['client_id'], $cfg['client_secret']);

        return $this->get(
            $cfg['base_url'] . '/api/v1/payments/status/' . urlencode($reference),
            ["Authorization: Bearer $token"]
        );
    }

    // ══════════════════════════════════════════════════════════════════════════
    //  NMB BANK
    // ══════════════════════════════════════════════════════════════════════════

    public function nmbPush(string $accountNumber, float $amount, string $reference, string $narration = 'Payment'): array
    {
        $cfg   = $this->config['nmb'];
        $token = $this->oauth2Token($cfg['token_url'], $cfg['client_id'], $cfg['client_secret']);

        $payload = [
            'sourceAccount'      => $accountNumber,
            'destinationAccount' => $cfg['merchant_account'],
            'amount'             => $amount,
            'currency'           => 'TZS',
            'narration'          => $narration,
            'externalReference'  => $reference,
            'callbackUrl'        => $cfg['callback_url'],
        ];

        return $this->post(
            $cfg['base_url'] . '/api/payments/v1/initiate',
            $payload,
            [
                "Authorization: Bearer $token",
                "X-Merchant-ID: {$cfg['merchant_id']}",
            ]
        );
    }

    public function nmbStatus(string $reference): array
    {
        $cfg   = $this->config['nmb'];
        $token = $this->oauth2Token($cfg['token_url'], $cfg['client_id'], $cfg['client_secret']);

        return $this->get(
            $cfg['base_url'] . '/api/payments/v1/status/' . urlencode($reference),
            ["Authorization: Bearer $token"]
        );
    }

    // ══════════════════════════════════════════════════════════════════════════
    //  STANBIC BANK TANZANIA
    // ══════════════════════════════════════════════════════════════════════════

    public function stanbicPush(string $accountNumber, float $amount, string $reference): array
    {
        $cfg   = $this->config['stanbic'];
        $token = $this->oauth2Token($cfg['token_url'], $cfg['client_id'], $cfg['client_secret']);

        $payload = [
            'payerAccount'   => $accountNumber,
            'payeeAccount'   => $cfg['merchant_account'],
            'amount'         => $amount,
            'currency'       => 'TZS',
            'reference'      => $reference,
            'callbackUrl'    => $cfg['callback_url'],
        ];

        return $this->post(
            $cfg['base_url'] . '/v1/collections/initiate',
            $payload,
            ["Authorization: Bearer $token"]
        );
    }

    // ══════════════════════════════════════════════════════════════════════════
    //  DTB BANK (Diamond Trust Bank)
    // ══════════════════════════════════════════════════════════════════════════

    public function dtbPush(string $accountNumber, float $amount, string $reference): array
    {
        $cfg   = $this->config['dtb'];
        $token = $this->oauth2Token($cfg['token_url'], $cfg['client_id'], $cfg['client_secret']);

        $payload = [
            'customerAccount' => $accountNumber,
            'merchantAccount' => $cfg['merchant_account'],
            'amount'          => $amount,
            'currency'        => 'TZS',
            'transactionRef'  => $reference,
            'callbackUrl'     => $cfg['callback_url'],
        ];

        return $this->post(
            $cfg['base_url'] . '/api/v1/collect',
            $payload,
            ["Authorization: Bearer $token"]
        );
    }

    // ══════════════════════════════════════════════════════════════════════════
    //  BANK TRANSFER (B2C Disbursement) — Pay out to any TZ bank account
    // ══════════════════════════════════════════════════════════════════════════

    /**
     * Send money from your merchant account to a customer's bank account.
     * Use CRDB Qwiksend / NMB Transfer as the backbone.
     */
    public function disburseToBankAccount(string $bank, string $toAccount, float $amount, string $reference): array
    {
        return match(strtoupper($bank)) {
            'CRDB'    => $this->crdbDisbursement($toAccount, $amount, $reference),
            'NMB'     => $this->nmbDisbursement($toAccount, $amount, $reference),
            'STANBIC' => $this->stanbicPush($toAccount, $amount, $reference),
            default   => ['error' => "Unsupported bank: $bank"],
        };
    }

    private function crdbDisbursement(string $toAccount, float $amount, string $reference): array
    {
        $cfg   = $this->config['crdb'];
        $token = $this->oauth2Token($cfg['token_url'], $cfg['client_id'], $cfg['client_secret']);

        return $this->post(
            $cfg['base_url'] . '/api/v1/payments/transfer',
            [
                'SourceAccount'      => $cfg['merchant_account'],
                'DestinationAccount' => $toAccount,
                'Amount'             => ['Amount' => $amount, 'Currency' => 'TZS'],
                'EndToEndId'         => $reference,
            ],
            ["Authorization: Bearer $token"]
        );
    }

    private function nmbDisbursement(string $toAccount, float $amount, string $reference): array
    {
        $cfg   = $this->config['nmb'];
        $token = $this->oauth2Token($cfg['token_url'], $cfg['client_id'], $cfg['client_secret']);

        return $this->post(
            $cfg['base_url'] . '/api/payments/v1/transfer',
            [
                'sourceAccount'      => $cfg['merchant_account'],
                'destinationAccount' => $toAccount,
                'amount'             => $amount,
                'currency'           => 'TZS',
                'externalReference'  => $reference,
            ],
            ["Authorization: Bearer $token"]
        );
    }

    // ══════════════════════════════════════════════════════════════════════════
    //  CALLBACK HANDLER
    // ══════════════════════════════════════════════════════════════════════════

    public function handleCallback(): array
    {
        $body = file_get_contents('php://input');
        $data = json_decode($body, true) ?? $_POST;

        $log = STORAGE_PATH . '/logs/bank_payments_' . date('Y-m-d') . '.log';
        file_put_contents($log, date('Y-m-d H:i:s') . ' ' . json_encode($data) . PHP_EOL, FILE_APPEND);

        return $data;
    }

    // ══════════════════════════════════════════════════════════════════════════
    //  HELPERS
    // ══════════════════════════════════════════════════════════════════════════

    private function oauth2Token(string $tokenUrl, string $clientId, string $clientSecret): string
    {
        $ch = curl_init($tokenUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query([
                'grant_type'    => 'client_credentials',
                'client_id'     => $clientId,
                'client_secret' => $clientSecret,
            ]),
            CURLOPT_HTTPHEADER     => ['Content-Type: application/x-www-form-urlencoded'],
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        $response = curl_exec($ch);
        curl_close($ch);

        $data = json_decode($response, true);
        return $data['access_token'] ?? '';
    }

    private function post(string $url, array $data, array $headers): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($data),
            CURLOPT_HTTPHEADER     => array_merge(['Content-Type: application/json', 'Accept: application/json'], $headers),
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        $response = curl_exec($ch);
        $error    = curl_error($ch);
        curl_close($ch);

        if ($error) return ['error' => $error];
        return json_decode($response, true) ?? ['raw' => $response];
    }

    private function get(string $url, array $headers): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPGET        => true,
            CURLOPT_HTTPHEADER     => array_merge(['Accept: application/json'], $headers),
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        $response = curl_exec($ch);
        $error    = curl_error($ch);
        curl_close($ch);

        if ($error) return ['error' => $error];
        return json_decode($response, true) ?? ['raw' => $response];
    }
}
