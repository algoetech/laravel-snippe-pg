<?php

namespace Snippe\LaravelSnippePg;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Snippe
{
    protected $client;
    protected $secretKey;
    protected $webhookSecret;
    protected $currency;
    protected $baseUri;

    public function __construct($config = [])
    {
        // Try DB first if enabled
        if (config('snippe.database.enabled', false)) {
            $this->loadFromDatabase();
        }

        $this->secretKey = $config['secret_key'] ?? $this->secretKey ?? config('snippe.secret_key');
        $this->webhookSecret = $config['webhook_secret'] ?? $this->webhookSecret ?? config('snippe.webhook_secret');
        $this->currency = $config['currency'] ?? config('snippe.currency', 'TZS');
        $this->baseUri = $config['base_uri'] ?? config('snippe.base_uri', 'https://api.snippe.sh');

        $this->refreshClient();
    }

    /**
     * Load settings from the database.
     */
    protected function loadFromDatabase()
    {
        $table = config('snippe.database.table', 'settings');
        $keyCol = config('snippe.database.key_column', 'key');
        $valCol = config('snippe.database.value_column', 'value');

        if (Schema::hasTable($table)) {
            $settings = DB::table($table)
                ->whereIn($keyCol, ['snippe_secret_key', 'snippe_webhook_secret'])
                ->pluck($valCol, $keyCol);

            if (isset($settings['snippe_secret_key'])) {
                $this->secretKey = $settings['snippe_secret_key'];
            }
            if (isset($settings['snippe_webhook_secret'])) {
                $this->webhookSecret = $settings['snippe_webhook_secret'];
            }
        }
    }

    /**
     * Refresh the Guzzle client with current settings.
     */
    protected function refreshClient()
    {
        $this->client = new Client([
            'base_uri' => $this->baseUri,
            'headers' => [
                'Authorization' => 'Bearer ' . $this->secretKey,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ],
        ]);
    }

    /**
     * Set the secret key dynamically.
     *
     * @param string $key
     * @return $this
     */
    public function setSecretKey($key)
    {
        $this->secretKey = $key;
        $this->refreshClient();
        return $this;
    }

    /**
     * Set the webhook secret dynamically.
     *
     * @param string $secret
     * @return $this
     */
    public function setWebhookSecret($secret)
    {
        $this->webhookSecret = $secret;
        return $this;
    }

    /**
     * Create a payment transaction.
     *
     * @param array $data
     * @param string|null $idempotencyKey
     * @return array
     * @throws GuzzleException
     * @throws \Exception
     */
    public function createPayment(array $data, $idempotencyKey = null)
    {
        $idempotencyKey = $idempotencyKey ?: uniqid('SNP_');

        $payload = [
            'payment_type' => $data['payment_type'] ?? 'mobile',
            'details' => [
                'amount' => (int) $data['amount'],
                'currency' => $data['currency'] ?? $this->currency,
            ],
            'phone_number' => $data['phone_number'],
            'customer' => [
                'firstname' => $data['first_name'] ?? 'Customer',
                'lastname' => $data['last_name'] ?? 'Name',
                'email' => $data['email'] ?? 'customer@email.com',
            ],
            'webhook_url' => $data['webhook_url'] ?? null,
            'metadata' => $data['metadata'] ?? [],
        ];

        try {
            $response = $this->client->post('/v1/payments', [
                'json' => $payload,
                'headers' => [
                    'Idempotency-Key' => $idempotencyKey,
                ],
            ]);

            $result = json_decode($response->getBody()->getContents(), true);

            if (!$result || !isset($result['status']) || $result['status'] !== 'success') {
                throw new \Exception("Invalid response from Snippe API: " . ($result['message'] ?? 'Unknown error'));
            }

            return $result;
        } catch (GuzzleException $e) {
            Log::error("Snippe API Error: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Verify the webhook signature.
     *
     * @param string $signature
     * @param string $payload
     * @return bool
     */
    public function verifyWebhook($signature, $payload)
    {
        if (empty($this->webhookSecret)) {
            return true; // Or false if you want to force verification
        }

        $expectedSignature = hash_hmac('sha256', $payload, $this->webhookSecret);

        return hash_equals($signature, $expectedSignature);
    }

    /**
     * Get transaction details
     * 
     * @param string $reference
     * @return array
     */
    public function getTransaction($reference)
    {
        try {
            $response = $this->client->get("/v1/payments/{$reference}");
            return json_decode($response->getBody()->getContents(), true);
        } catch (GuzzleException $e) {
            Log::error("Snippe API Get Transaction Error: " . $e->getMessage());
            throw $e;
        }
    }
}
