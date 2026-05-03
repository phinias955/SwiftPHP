<?php

namespace App\Controllers;

use Core\Http\Controller;
use Core\Payment\TanzaniaPayment;
use Core\Payment\SelcomPayment;
use Core\Payment\AzamPayment;
use Core\Payment\BankPayment;
use Core\Security\Security;
use Core\Database\DB;

class PaymentController extends Controller
{
    private array $gateways;

    public function __construct($request, $response)
    {
        parent::__construct($request, $response);

        $tz = new TanzaniaPayment();
        $this->gateways = [
            'mpesa'   => $tz,
            'tigo'    => $tz,
            'airtel'  => $tz,
            'halotel' => $tz,
            'selcom'  => new SelcomPayment(),
            'azampay' => new AzamPayment(),
            'crdb'    => new BankPayment(),
            'nmb'     => new BankPayment(),
            'stanbic' => new BankPayment(),
            'dtb'     => new BankPayment(),
        ];
    }

    public function showForm(): void
    {
        $this->view('payment/form');
    }

    public function process(): void
    {
        $errors = $this->validate([
            'phone'  => 'required',
            'amount' => 'required|numeric',
        ]);

        if (!empty($errors)) {
            $this->json(['success' => false, 'errors' => $errors], 422);
            return;
        }

        $phone  = $this->request->post('phone');
        $amount = (float) $this->request->post('amount');

        if (!Security::validatePhone($phone)) {
            $this->json(['success' => false, 'errors' => ['phone' => 'Invalid Tanzanian phone number.']], 422);
            return;
        }

        if (!Security::validateAmount($amount, 100, 10_000_000)) {
            $this->json(['success' => false, 'errors' => ['amount' => 'Amount must be between TZS 100 and 10,000,000.']], 422);
            return;
        }

        $reference = 'TXN-' . strtoupper(bin2hex(random_bytes(8)));

        try {
            DB::execute(
                "INSERT INTO transactions (reference, phone, amount, status, created_at) VALUES (?, ?, ?, 'pending', NOW())",
                [$reference, $phone, $amount]
            );
        } catch (\PDOException $e) {
            if ($e->getCode() === '23000') {
                $this->json(['success' => false, 'error' => 'Duplicate transaction. Please retry.'], 409);
                return;
            }
            throw $e;
        }

        // TanzaniaPayment auto-detects MNO from phone prefix
        $result = $this->gateways['mpesa']->pay($phone, $amount, $reference);

        $status = isset($result['error']) ? 'failed' : 'processing';
        DB::execute(
            "UPDATE transactions SET status = ?, gateway_response = ? WHERE reference = ?",
            [$status, json_encode($result), $reference]
        );

        $this->json([
            'success'   => !isset($result['error']),
            'reference' => $reference,
            'result'    => $result,
        ]);
    }

    public function callback(): void
    {
        $uri      = $this->request->uri();
        $provider = basename($uri);

        $gateway = $this->gateways[$provider] ?? null;
        if (!$gateway) {
            Security::log('callback_unknown_provider', ['uri' => $uri]);
            $this->json(['status' => 'unknown_provider'], 400);
            return;
        }

        if (!$this->verifyCallbackSignature($provider)) {
            Security::log('callback_signature_fail', [
                'provider' => $provider,
                'ip'       => $this->request->ip(),
            ]);
            $this->json(['status' => 'rejected'], 403);
            return;
        }

        $data = $gateway->handleCallback();

        $reference = $data['input_TransactionReference']
            ?? $data['orderId']
            ?? $data['reference']
            ?? $data['externalId']
            ?? null;

        if ($reference) {
            $isSuccess = ($data['output_ResponseCode'] ?? '') === 'INS-0'
                || in_array(
                    strtoupper($data['transactionStatus'] ?? $data['status'] ?? ''),
                    ['SUCCESS', 'SUCCESSFUL', 'COMPLETED']
                );

            DB::execute(
                "UPDATE transactions SET status = ?, provider = ?, gateway_response = ? WHERE reference = ?",
                [$isSuccess ? 'completed' : 'failed', $provider, json_encode($data), $reference]
            );
        }

        $this->json(['status' => 'received']);
    }

    private function verifyCallbackSignature(string $provider): bool
    {
        $cfg = require ROOT_PATH . '/config/payment.php';

        if ($provider === 'selcom') {
            $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
            $body       = file_get_contents('php://input');
            $expected   = 'SELCOM ' . base64_encode(
                hash_hmac('sha256', $body, $cfg['selcom']['api_secret'], true)
            );
            return hash_equals($expected, $authHeader);
        }

        if ($provider === 'azampay') {
            $incoming = $_SERVER['HTTP_X_API_KEY'] ?? '';
            return hash_equals($cfg['azampay']['api_key'], $incoming);
        }

        // MNO callbacks: log IP and accept (add IP allowlist per provider in production)
        Security::log('callback_received', [
            'provider' => $provider,
            'ip'       => $this->request->ip(),
        ]);
        return true;
    }
}
