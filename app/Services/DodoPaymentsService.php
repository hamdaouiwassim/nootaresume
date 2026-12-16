<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DodoPaymentsService
{
    /**
     * Get configured Dodo Payments environment ('test_mode' or 'live_mode').
     */
    public function getEnvironment(): string
    {
        $env = config('services.dodo.environment', 'test_mode');

        return in_array($env, ['live_mode', 'live', 'production'], true)
            ? 'live_mode'
            : 'test_mode';
    }

    /**
     * Get the Checkout SDK mode ('test' or 'live').
     */
    public function getSdkMode(): string
    {
        return $this->getEnvironment() === 'live_mode' ? 'live' : 'test';
    }

    /**
     * Get the Dodo Payments REST API base URL.
     */
    public function getBaseUrl(): string
    {
        return $this->getEnvironment() === 'live_mode'
            ? 'https://live.dodopayments.com'
            : 'https://test.dodopayments.com';
    }

    /**
     * Get the server-side Bearer API key.
     */
    public function getApiKey(): ?string
    {
        return config('services.dodo.api_key');
    }

    /**
     * Get the Standard Webhooks signing secret.
     */
    public function getWebhookSecret(): ?string
    {
        return config('services.dodo.webhook_secret');
    }

    /**
     * Check if Dodo Payments credentials are configured.
     */
    public function isConfigured(): bool
    {
        return !empty($this->getApiKey());
    }

    /**
     * Get configured Dodo product ID for a plan ('single', 'sprint', 'lifetime', 'monthly', 'annual').
     */
    public function getProductId(string $plan): ?string
    {
        return config("services.dodo.products.{$plan}");
    }

    /**
     * Resolve internal plan key from a Dodo product ID.
     */
    public function resolvePlanByProductId(?string $productId): ?string
    {
        if (empty($productId)) {
            return null;
        }

        $products = config('services.dodo.products', []);
        foreach ($products as $plan => $configuredId) {
            if (!empty($configuredId) && $configuredId === $productId) {
                return (string) $plan;
            }
        }

        return null;
    }

    /**
     * Verify a Dodo Payments Standard Webhooks HMAC-SHA256 signature.
     * Headers: webhook-id, webhook-timestamp, webhook-signature (e.g. "v1,<base64>").
     */
    public function verifyWebhookSignature(
        string $rawContent,
        ?string $webhookId,
        ?string $webhookTimestamp,
        ?string $signatureHeader
    ): bool {
        $secret = $this->getWebhookSecret();

        if (empty($secret)) {
            Log::info('Dodo webhook signature verification skipped: DODO_PAYMENTS_WEBHOOK_SECRET is empty.');
            return true;
        }

        if (empty($webhookId) || empty($webhookTimestamp) || empty($signatureHeader)) {
            Log::warning('Dodo webhook rejected: missing Standard Webhooks headers.');
            return false;
        }

        if (!is_numeric($webhookTimestamp)) {
            Log::warning('Dodo webhook rejected: non-numeric webhook-timestamp header.');
            return false;
        }

        $timestamp = (int) $webhookTimestamp;
        if (abs(time() - $timestamp) > 600) {
            Log::warning('Dodo webhook rejected: timestamp outside 10-minute tolerance window.', [
                'current' => time(),
                'timestamp' => $timestamp,
            ]);
            return false;
        }

        $signingKey = $this->decodeSigningSecret($secret);
        $signedPayload = "{$webhookId}.{$webhookTimestamp}.{$rawContent}";
        $expectedSignature = base64_encode(hash_hmac('sha256', $signedPayload, $signingKey, true));

        // Header may contain multiple space-separated versioned signatures: "v1,<sig1> v1,<sig2>"
        $candidates = preg_split('/\s+/', trim($signatureHeader)) ?: [];
        foreach ($candidates as $candidate) {
            $parts = explode(',', trim($candidate), 2);
            if (count($parts) === 2 && $parts[0] === 'v1' && hash_equals($expectedSignature, $parts[1])) {
                return true;
            }
        }

        return false;
    }

    /**
     * Create a Dodo Payments Checkout Session (`POST /checkouts`).
     */
    public function createCheckoutSession(
        User $user,
        string $plan,
        string $returnUrl,
        ?string $templateSlug = null,
        ?string $productIdOverride = null
    ): ?array {
        $apiKey = $this->getApiKey();
        $productId = $productIdOverride ?: $this->getProductId($plan);

        if (empty($apiKey) || empty($productId)) {
            return null;
        }

        $metadata = array_filter([
            'user_id' => (string) $user->id,
            'plan' => $plan,
            'template_slug' => $templateSlug,
        ], static fn ($v) => $v !== null && $v !== '');

        $payload = [
            'product_cart' => [
                [
                    'product_id' => $productId,
                    'quantity' => 1,
                ],
            ],
            'customer' => [
                'email' => $user->email,
                'name' => $user->name,
            ],
            'return_url' => $returnUrl,
            'metadata' => $metadata,
        ];

        try {
            $response = Http::withToken($apiKey)
                ->baseUrl($this->getBaseUrl())
                ->acceptJson()
                ->post('/checkouts', $payload);

            if ($response->successful()) {
                return $response->json();
            }

            Log::error('Dodo Payments createCheckoutSession error', [
                'status' => $response->status(),
                'response' => $response->json(),
            ]);
        } catch (\Throwable $e) {
            Log::error('Dodo Payments createCheckoutSession exception: ' . $e->getMessage());
        }

        return null;
    }

    /**
     * Retrieve an existing Checkout Session status (`GET /checkouts/{id}`).
     */
    public function getCheckoutSession(string $sessionId): ?array
    {
        $apiKey = $this->getApiKey();
        if (empty($apiKey) || empty($sessionId)) {
            return null;
        }

        try {
            $response = Http::withToken($apiKey)
                ->baseUrl($this->getBaseUrl())
                ->acceptJson()
                ->get("/checkouts/{$sessionId}");

            if ($response->successful()) {
                return $response->json();
            }
        } catch (\Throwable $e) {
            Log::warning('Dodo Payments getCheckoutSession error: ' . $e->getMessage());
        }

        return null;
    }

    /**
     * Create a Dodo Payments Customer Portal session link.
     */
    public function getCustomerPortalUrl(string $customerId): ?string
    {
        $apiKey = $this->getApiKey();
        if (empty($apiKey) || empty($customerId)) {
            return null;
        }

        try {
            $response = Http::withToken($apiKey)
                ->baseUrl($this->getBaseUrl())
                ->acceptJson()
                ->post("/customers/{$customerId}/customer-portal/session", []);

            if ($response->successful()) {
                return $response->json('link');
            }
        } catch (\Throwable $e) {
            Log::warning('Dodo Payments getCustomerPortalUrl error: ' . $e->getMessage());
        }

        return null;
    }

    /**
     * Cancel a recurring Dodo Payments subscription at next billing period.
     */
    public function cancelSubscription(string $subscriptionId): bool
    {
        $apiKey = $this->getApiKey();
        if (empty($apiKey) || empty($subscriptionId)) {
            return false;
        }

        try {
            $response = Http::withToken($apiKey)
                ->baseUrl($this->getBaseUrl())
                ->acceptJson()
                ->patch("/subscriptions/{$subscriptionId}", [
                    'cancel_at_next_billing_date' => true,
                ]);

            return $response->successful();
        } catch (\Throwable $e) {
            Log::error('Dodo Payments cancelSubscription error: ' . $e->getMessage());
        }

        return false;
    }

    protected function decodeSigningSecret(string $secret): string
    {
        if (str_starts_with($secret, 'whsec_')) {
            $decoded = base64_decode(substr($secret, strlen('whsec_')), true);
            if ($decoded !== false) {
                return $decoded;
            }
        }

        return $secret;
    }
}

