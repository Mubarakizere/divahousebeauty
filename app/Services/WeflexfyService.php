<?php

namespace App\Services;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Facades\Http;

class WeflexfyService
{
    public const MOBILE_PROVIDERS = [
        'MTN'    => 'MTN Mobile Money (078 / 079)',
        'AIRTEL' => 'Airtel Money (072 / 073)',
    ];

    public const BANK_PROVIDERS = [
        'BK'         => 'Bank of Kigali (BK)',
        'EQUITY'     => 'Equity Bank Rwanda',
        'GTBANK'     => 'Guaranty Trust Bank (GTBank)',
        'I&M'        => 'I&M Bank Rwanda',
        'BOA'        => 'Bank of Africa (BOA)',
        'BPR'        => 'BPR Bank Rwanda',
        'ECOBANK'    => 'Ecobank Rwanda',
        'ACCESS'     => 'Access Bank Rwanda',
        'COGEBANQUE' => 'Cogebanque',
        'BRD'        => 'Development Bank of Rwanda (BRD)',
        'AB BANK'    => 'AB Bank Rwanda',
        'UNGUKA'     => 'Unguka Bank',
    ];

    private string $apiUrl;
    private ?string $accessKey;
    private ?string $secretKey;
    private ?string $companyAccessKey;
    private ?string $companySecretKey;

    public function __construct()
    {
        $this->apiUrl           = rtrim((string) config('services.weflexfy.api_url', 'https://api.weflexfy.com'), '/');
        $this->accessKey        = config('services.weflexfy.access_key');
        $this->secretKey        = config('services.weflexfy.secret_key');
        $this->companyAccessKey = config('services.weflexfy.company_access_key');
        $this->companySecretKey = config('services.weflexfy.company_secret_key');
    }

    public static function allProviderCodes(): array
    {
        return array_merge(array_keys(self::MOBILE_PROVIDERS), array_keys(self::BANK_PROVIDERS));
    }

    public function hasCompanyAccessKey(): bool
    {
        return !empty($this->companyAccessKey);
    }

    public function hasCompanySecretKey(): bool
    {
        return !empty($this->companySecretKey);
    }

    /**
     * Initiate a new payment collection with Weflexfy (App key).
     */
    public function initiatePayment(array $data)
    {
        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
            'access_key'   => $this->accessKey,
        ])->post($this->apiUrl . '/api/v1/payment/initiate', $data);

        if ($response->successful()) {
            return $response->json();
        }

        \Log::error('Weflexfy payment initiation failed', [
            'status' => $response->status(),
            'body'   => $response->body(),
        ]);

        throw new \Exception('Payment initiation failed: ' . $response->body());
    }

    /**
     * Check company wallet balance and fixed disbursement fee.
     * GET /api/v1/vendor/wallet/balance
     */
    public function getCompanyWalletBalance(): array
    {
        if (empty($this->companyAccessKey)) {
            throw new \RuntimeException('WEFLEXFY_COMPANY_ACCESS_KEY is not configured.');
        }

        $response = Http::withHeaders([
            'access_key' => $this->companyAccessKey,
            'Accept'     => 'application/json',
        ])->timeout(15)->get($this->apiUrl . '/api/v1/vendor/wallet/balance');

        $json = $response->json();

        if (!$response->successful()) {
            $message = (is_array($json) ? ($json['message'] ?? $json['error'] ?? null) : null)
                ?: 'Failed to fetch wallet balance (HTTP ' . $response->status() . ').';

            throw new \RuntimeException($message, $response->status());
        }

        return [
            'currency'              => (string) ($json['currency'] ?? 'RWF'),
            'balance'               => (float) ($json['balance'] ?? 0),
            'disbursementFeeAmount' => (int) ($json['disbursementFeeAmount'] ?? 0),
        ];
    }

    /**
     * Initiate a company wallet withdrawal (MoMo or Rwanda bank account).
     * POST /api/v1/vendor/wallet/withdraw
     */
    public function initiateCompanyWithdrawal(array $payload): array
    {
        if (empty($this->companyAccessKey)) {
            throw new \RuntimeException('WEFLEXFY_COMPANY_ACCESS_KEY is not configured.');
        }

        $body = [
            'amount'            => (int) $payload['amount'],
            'phoneNumber'       => (string) $payload['phoneNumber'],
            'requestId'         => (string) $payload['requestId'],
            'expectedFeeAmount' => (int) $payload['expectedFeeAmount'],
        ];

        if (!empty($payload['destinationProvider'])) {
            $body['destinationProvider'] = (string) $payload['destinationProvider'];
        }

        $response = Http::withHeaders([
            'access_key'   => $this->companyAccessKey,
            'Content-Type' => 'application/json',
            'Accept'       => 'application/json',
        ])->timeout(25)->post($this->apiUrl . '/api/v1/vendor/wallet/withdraw', $body);

        $json = $response->json();

        return [
            'status'     => $response->status(),
            'successful' => $response->successful(),
            'data'       => is_array($json) ? $json : [],
            'body'       => $response->body(),
        ];
    }

    /**
     * Strictly verify a withdrawal webhook JWT using company secret key and HS256 only.
     */
    public function verifyWithdrawalWebhookToken(string $token): array
    {
        if (empty($this->companySecretKey)) {
            throw new \RuntimeException('WEFLEXFY_COMPANY_SECRET_KEY is not configured.');
        }

        $decoded = JWT::decode($token, new Key($this->companySecretKey, 'HS256'));
        $claims  = json_decode(json_encode($decoded), true);

        if (!is_array($claims)) {
            throw new \UnexpectedValueException('Invalid withdrawal webhook claims.');
        }

        if (empty($claims['disbursementRef']) || !is_string($claims['disbursementRef'])) {
            throw new \UnexpectedValueException('Missing disbursementRef in withdrawal claims.');
        }

        if (!in_array($claims['status'] ?? null, ['SUCCESS', 'FAILED'], true)) {
            throw new \UnexpectedValueException('Invalid status in withdrawal claims.');
        }

        return $claims;
    }

    /**
     * Verify payment webhook JWT token or decode payload.
     */
    public function verifyWebhookToken(?string $token)
    {
        if (empty($token)) {
            return [];
        }

        try {
            if (!class_exists('Firebase\JWT\JWT')) {
                $parts = explode('.', $token);
                if (count($parts) === 3) {
                    $payload = base64_decode($parts[1]);
                    return json_decode($payload, true) ?? [];
                }
                return [];
            }

            if (!empty($this->secretKey)) {
                $decoded = JWT::decode($token, new Key($this->secretKey, 'HS256'));
            } else {
                $parts = explode('.', $token);
                if (count($parts) === 3) {
                    $payload = base64_decode($parts[1]);
                    return json_decode($payload, true) ?? [];
                }
                return [];
            }

            return json_decode(json_encode($decoded), true) ?? [];
        } catch (\Exception $e) {
            \Log::error('Webhook JWT verification failed', [
                'error' => $e->getMessage(),
            ]);

            $parts = explode('.', $token);
            if (count($parts) === 3) {
                $payload = base64_decode($parts[1]);
                $decodedArray = json_decode($payload, true);
                if (is_array($decodedArray)) {
                    \Log::warning('Using fallback JWT payload decoding without signature verification');
                    return $decodedArray;
                }
            }

            throw new \Exception('Webhook verification failed: ' . $e->getMessage());
        }
    }
}
