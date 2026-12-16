<?php

namespace Tests\Feature;

use App\Models\Resume;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DodoEntitlementsTest extends TestCase
{
    use RefreshDatabase;

    private function signWebhook(string $rawBody, string $rawSecret, string $msgId = 'msg_001', ?string $ts = null): array
    {
        $ts = $ts ?? (string) time();
        $sig = base64_encode(hash_hmac('sha256', "{$msgId}.{$ts}.{$rawBody}", $rawSecret, true));

        return [
            'HTTP_webhook-id' => $msgId,
            'HTTP_webhook-timestamp' => $ts,
            'HTTP_webhook-signature' => "v1,{$sig}",
            'CONTENT_TYPE' => 'application/json',
        ];
    }

    public function test_free_user_can_download_classic_minimal_once(): void
    {
        $user = User::factory()->create([
            'free_downloads_used' => 0,
            'has_lifetime_access' => false,
            'sprint_expires_at' => null,
            'unlocked_template_slugs' => [],
        ]);

        $this->assertTrue($user->canDownloadTemplate('classic-minimal'));
        $this->assertTrue($user->canDownloadTemplate('classic'));
        $this->assertFalse($user->canDownloadTemplate('modern-executive'));

        $user->increment('free_downloads_used');

        $this->assertFalse($user->canDownloadTemplate('classic-minimal'));
    }

    public function test_single_template_pass_grants_access_to_unlocked_slug(): void
    {
        $user = User::factory()->create([
            'free_downloads_used' => 1,
            'has_lifetime_access' => false,
            'sprint_expires_at' => null,
            'unlocked_template_slugs' => ['creative-portfolio'],
        ]);

        $this->assertTrue($user->canDownloadTemplate('creative-portfolio'));
        $this->assertFalse($user->canDownloadTemplate('tech-minimal'));
    }

    public function test_active_sprint_and_lifetime_grant_full_template_access(): void
    {
        $sprintUser = User::factory()->create([
            'sprint_expires_at' => now()->addDays(10),
            'has_lifetime_access' => false,
        ]);

        $this->assertTrue($sprintUser->hasActiveSprint());
        $this->assertTrue($sprintUser->hasAtsAccess());
        $this->assertTrue($sprintUser->canDownloadTemplate('any-pro-template'));

        $lifetimeUser = User::factory()->create([
            'sprint_expires_at' => null,
            'has_lifetime_access' => true,
        ]);

        $this->assertTrue($lifetimeUser->hasAtsAccess());
        $this->assertTrue($lifetimeUser->canDownloadTemplate('any-pro-template'));
    }

    public function test_api_dodo_webhook_rejects_invalid_hmac_signature(): void
    {
        config(['services.dodo.webhook_secret' => 'whsec_' . base64_encode('test_secret_key')]);

        $payload = json_encode(['type' => 'payment.succeeded']);

        $response = $this->call(
            'POST',
            '/api/dodo/webhook',
            [],
            [],
            [],
            [
                'HTTP_webhook-id' => 'msg_bad',
                'HTTP_webhook-timestamp' => (string) time(),
                'HTTP_webhook-signature' => 'v1,bad_hash',
                'CONTENT_TYPE' => 'application/json',
            ],
            $payload
        );

        $response->assertStatus(403);
    }

    public function test_api_dodo_webhook_provisions_single_template_pass(): void
    {
        $rawSecret = 'dodo_webhook_secret_key';
        config([
            'services.dodo.webhook_secret' => 'whsec_' . base64_encode($rawSecret),
            'services.dodo.products.single' => 'pdt_single_test',
            'services.dodo.products.sprint' => 'pdt_sprint_test',
            'services.dodo.products.lifetime' => 'pdt_lifetime_test',
        ]);

        $user = User::factory()->create([
            'unlocked_template_slugs' => [],
        ]);

        $raw = json_encode([
            'type' => 'payment.succeeded',
            'data' => [
                'payment_id' => 'pay_single_01',
                'customer' => ['customer_id' => 'cus_12345'],
                'metadata' => [
                    'user_id' => (string) $user->id,
                    'template_slug' => 'tech-minimal',
                ],
                'product_cart' => [
                    ['product_id' => 'pdt_single_test', 'quantity' => 1],
                ],
            ],
        ]);

        $response = $this->call('POST', '/api/dodo/webhook', [], [], [], $this->signWebhook($raw, $rawSecret), $raw);

        $response->assertStatus(200);
        $response->assertJson(['status' => 'success']);

        $user->refresh();
        $this->assertEquals('cus_12345', $user->dodo_customer_id);
        $this->assertEquals('pay_single_01', $user->dodo_payment_id);
        $this->assertTrue(in_array('tech-minimal', $user->unlocked_template_slugs, true));
        $this->assertTrue($user->canDownloadTemplate('tech-minimal'));
    }

    public function test_api_dodo_webhook_provisions_14_day_career_sprint(): void
    {
        $rawSecret = 'dodo_webhook_secret_key';
        config([
            'services.dodo.webhook_secret' => 'whsec_' . base64_encode($rawSecret),
            'services.dodo.products.single' => 'pdt_single_test',
            'services.dodo.products.sprint' => 'pdt_sprint_test',
            'services.dodo.products.lifetime' => 'pdt_lifetime_test',
        ]);

        $user = User::factory()->create([
            'ai_credits' => 3,
            'sprint_expires_at' => null,
        ]);

        $raw = json_encode([
            'type' => 'payment.succeeded',
            'data' => [
                'payment_id' => 'pay_sprint_01',
                'customer' => ['customer_id' => 'cus_sprint_123'],
                'metadata' => ['user_id' => (string) $user->id],
                'product_cart' => [['product_id' => 'pdt_sprint_test', 'quantity' => 1]],
            ],
        ]);

        $response = $this->call('POST', '/api/dodo/webhook', [], [], [], $this->signWebhook($raw, $rawSecret, 'msg_002'), $raw);

        $response->assertStatus(200);

        $user->refresh();
        $this->assertEquals(53, $user->ai_credits);
        $this->assertNotNull($user->sprint_expires_at);
        $this->assertTrue($user->hasActiveSprint());
        $this->assertTrue($user->hasAtsAccess());
    }

    public function test_api_dodo_webhook_provisions_lifetime_career_pass(): void
    {
        $rawSecret = 'dodo_webhook_secret_key';
        config([
            'services.dodo.webhook_secret' => 'whsec_' . base64_encode($rawSecret),
            'services.dodo.products.single' => 'pdt_single_test',
            'services.dodo.products.sprint' => 'pdt_sprint_test',
            'services.dodo.products.lifetime' => 'pdt_lifetime_test',
        ]);

        $user = User::factory()->create([
            'ai_credits' => 3,
            'has_lifetime_access' => false,
        ]);

        $raw = json_encode([
            'type' => 'payment.succeeded',
            'data' => [
                'payment_id' => 'pay_life_01',
                'customer' => ['customer_id' => 'cus_life_999'],
                'metadata' => ['user_id' => (string) $user->id],
                'product_cart' => [['product_id' => 'pdt_lifetime_test', 'quantity' => 1]],
            ],
        ]);

        $response = $this->call('POST', '/api/dodo/webhook', [], [], [], $this->signWebhook($raw, $rawSecret, 'msg_003'), $raw);

        $response->assertStatus(200);

        $user->refresh();
        $this->assertEquals(153, $user->ai_credits);
        $this->assertTrue($user->has_lifetime_access);
        $this->assertTrue($user->hasAtsAccess());
    }

    public function test_pdf_export_authorization_gate(): void
    {
        $user = User::factory()->create([
            'free_downloads_used' => 1,
            'has_lifetime_access' => false,
            'sprint_expires_at' => null,
            'unlocked_template_slugs' => [],
        ]);

        $resume = Resume::create([
            'user_id' => $user->id,
            'title' => 'Software Engineer Resume',
            'name' => 'Jane Doe',
            'template' => 'executive-modern',
        ]);

        $response = $this->actingAs($user)->getJson(route('resumes.export.pdf', ['resume' => $resume->id]));
        $response->assertStatus(403);
        $response->assertJson([
            'error' => 'paywall_required',
            'open_paywall' => true,
        ]);

        $user->update(['sprint_expires_at' => now()->addDays(5)]);

        $successResponse = $this->actingAs($user)->getJson(route('resumes.export.pdf', ['resume' => $resume->id]));
        $successResponse->assertStatus(200);
        $successResponse->assertJson(['authorized' => true]);
    }
}

