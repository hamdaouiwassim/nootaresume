<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DodoBillingTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_when_accessing_checkout(): void
    {
        $response = $this->get(route('checkout', ['plan' => 'sprint']));
        $response->assertRedirect(route('login'));
    }

    public function test_checkout_route_renders_sandbox_page_when_dodo_unconfigured(): void
    {
        config(['services.dodo.api_key' => null]);

        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('checkout', ['plan' => 'lifetime']));
        $response->assertStatus(200);
        $response->assertSee('Upgrade to NootaResume Pro');
        $response->assertSee('Dodo Payments Sandbox Simulator');
        $response->assertSee('$29.00');
    }

    public function test_checkout_route_renders_dodo_page_when_api_key_configured(): void
    {
        config([
            'services.dodo.api_key' => 'dodo_test_api_key_123',
            'services.dodo.environment' => 'test_mode',
            'services.dodo.products.sprint' => 'pdt_test_sprint_01',
        ]);

        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('checkout', ['plan' => 'sprint']));
        $response->assertStatus(200);
        $response->assertSee('Secure Dodo Payments Checkout');
        $response->assertSee('pdt_test_sprint_01');
    }

    public function test_create_checkout_session_calls_dodo_api_and_returns_checkout_url(): void
    {
        config([
            'services.dodo.api_key' => 'dodo_test_api_key_123',
            'services.dodo.environment' => 'test_mode',
            'services.dodo.products.sprint' => 'pdt_test_sprint_01',
        ]);

        Http::fake([
            'https://test.dodopayments.com/checkouts' => Http::response([
                'session_id' => 'cks_test_12345',
                'checkout_url' => 'https://test.checkout.dodopayments.com/session/cks_test_12345',
            ], 200),
        ]);

        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson(route('checkout.session'), [
            'plan' => 'sprint',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'session_id' => 'cks_test_12345',
            'checkout_url' => 'https://test.checkout.dodopayments.com/session/cks_test_12345',
        ]);
    }

    public function test_checkout_success_does_not_grant_unverified_entitlements(): void
    {
        $user = User::factory()->create([
            'is_pro' => false,
            'ai_credits' => 3,
            'subscription_plan' => null,
            'pro_expires_at' => null,
        ]);

        $response = $this->actingAs($user)->get(route('checkout.success', [
            'plan' => 'lifetime',
            'payment_id' => 'pay_forged_123',
        ]));
        $response->assertRedirect(route('resumes.index'));
        $response->assertSessionHas('success');

        $user->refresh();
        $this->assertFalse($user->isPro());
        $this->assertFalse((bool) $user->has_lifetime_access);
        $this->assertNull($user->subscription_plan);
        $this->assertEquals(3, $user->ai_credits);
    }

    public function test_checkout_cancel_redirects_to_pricing(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('checkout.cancel'));
        $response->assertRedirect(route('pricing'));
        $response->assertSessionHas('info');
    }

    public function test_dodo_webhook_rejects_requests_when_secret_is_empty(): void
    {
        config(['services.dodo.webhook_secret' => null]);

        $response = $this->postJson(route('webhook.dodo'), [
            'type' => 'payment.succeeded',
            'data' => ['metadata' => ['user_id' => '1', 'plan' => 'lifetime']],
        ]);

        $response->assertStatus(400);
    }

    public function test_dodo_webhook_payment_succeeded_activates_pro(): void
    {
        $rawSecret = 'test_webhook_secret_key_32bytes_1';
        config([
            'services.dodo.webhook_secret' => 'whsec_'.base64_encode($rawSecret),
            'services.dodo.products.sprint' => 'pdt_sprint_1',
        ]);

        $user = User::factory()->create([
            'is_pro' => false,
            'dodo_customer_id' => null,
            'dodo_subscription_id' => null,
        ]);

        $payload = [
            'type' => 'payment.succeeded',
            'data' => [
                'payment_id' => 'pay_test_789',
                'subscription_id' => 'sub_test_987654',
                'customer' => [
                    'customer_id' => 'cus_test_123456',
                    'email' => $user->email,
                ],
                'product_cart' => [
                    ['product_id' => 'pdt_sprint_1', 'quantity' => 1],
                ],
                'metadata' => [
                    'user_id' => (string) $user->id,
                    'plan' => 'sprint',
                ],
            ],
        ];

        $rawBody = json_encode($payload);
        $msgId = 'msg_activate_01';
        $ts = (string) time();
        $sig = base64_encode(hash_hmac('sha256', "{$msgId}.{$ts}.{$rawBody}", $rawSecret, true));

        $response = $this->call('POST', route('webhook.dodo'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_webhook-id' => $msgId,
            'HTTP_webhook-timestamp' => $ts,
            'HTTP_webhook-signature' => "v1,{$sig}",
        ], $rawBody);
        $response->assertStatus(200);
        $response->assertJson(['received' => true]);

        $user->refresh();
        $this->assertTrue($user->isPro());
        $this->assertTrue($user->hasActiveSprint());
        $this->assertEquals('cus_test_123456', $user->dodo_customer_id);
        $this->assertEquals('sub_test_987654', $user->dodo_subscription_id);
        $this->assertEquals('pay_test_789', $user->dodo_payment_id);
    }

    public function test_dodo_webhook_subscription_cancelled_revokes_pro(): void
    {
        $rawSecret = 'test_webhook_secret_key_32bytes_2';
        config(['services.dodo.webhook_secret' => 'whsec_'.base64_encode($rawSecret)]);

        $user = User::factory()->create([
            'is_pro' => true,
            'subscription_plan' => 'monthly',
            'dodo_subscription_id' => 'sub_active_to_cancel',
            'pro_expires_at' => now()->addDays(20),
        ]);

        $payload = [
            'type' => 'subscription.cancelled',
            'data' => [
                'subscription_id' => 'sub_active_to_cancel',
                'next_billing_date' => now()->subDay()->toIso8601String(),
            ],
        ];

        $rawBody = json_encode($payload);
        $msgId = 'msg_cancel_01';
        $ts = (string) time();
        $sig = base64_encode(hash_hmac('sha256', "{$msgId}.{$ts}.{$rawBody}", $rawSecret, true));

        $response = $this->call('POST', route('webhook.dodo'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_webhook-id' => $msgId,
            'HTTP_webhook-timestamp' => $ts,
            'HTTP_webhook-signature' => "v1,{$sig}",
        ], $rawBody);
        $response->assertStatus(200);

        $user->refresh();
        $this->assertFalse($user->isPro());
    }

    public function test_dodo_webhook_standard_webhooks_signature_verification(): void
    {
        $rawSecret = 'super_secret_dodo_signing_key_32bytes!';
        $secret = 'whsec_'.base64_encode($rawSecret);
        config(['services.dodo.webhook_secret' => $secret]);

        $payload = [
            'type' => 'payment.succeeded',
            'data' => [
                'payment_id' => 'pay_sig_verified',
                'customer' => ['customer_id' => 'cus_sig_01'],
                'metadata' => [
                    'user_id' => (string) User::factory()->create(['is_pro' => false])->id,
                    'plan' => 'lifetime',
                ],
            ],
        ];
        $rawPayload = json_encode($payload);
        $ts = (string) time();
        $msgId = 'msg_test_001';

        $badResponse = $this->call(
            'POST',
            route('webhook.dodo'),
            [],
            [],
            [],
            [
                'HTTP_webhook-id' => $msgId,
                'HTTP_webhook-timestamp' => $ts,
                'HTTP_webhook-signature' => 'v1,invalid_signature',
                'CONTENT_TYPE' => 'application/json',
            ],
            $rawPayload
        );
        $badResponse->assertStatus(400);

        $expectedSig = base64_encode(hash_hmac('sha256', "{$msgId}.{$ts}.{$rawPayload}", $rawSecret, true));

        $validResponse = $this->call(
            'POST',
            route('webhook.dodo'),
            [],
            [],
            [],
            [
                'HTTP_webhook-id' => $msgId,
                'HTTP_webhook-timestamp' => $ts,
                'HTTP_webhook-signature' => "v1,{$expectedSig}",
                'CONTENT_TYPE' => 'application/json',
            ],
            $rawPayload
        );
        $validResponse->assertStatus(200);
    }

    public function test_account_page_displays_active_dodo_details_and_cancels(): void
    {
        config(['services.dodo.api_key' => 'dodo_test_key']);
        Http::fake([
            'https://test.dodopayments.com/subscriptions/sub_active_test' => Http::response(['status' => 'cancelled'], 200),
        ]);

        $user = User::factory()->create([
            'is_pro' => true,
            'subscription_plan' => 'annual',
            'dodo_subscription_id' => 'sub_active_test',
            'pro_expires_at' => now()->addMonths(11),
        ]);

        $response = $this->actingAs($user)->get(route('account.index'));
        $response->assertStatus(200);
        $response->assertSee('Pro Active');
        $response->assertSee('Annual');
        $response->assertSee('Cancel Subscription');

        $cancelResponse = $this->actingAs($user)->post(route('billing.cancel'));
        $cancelResponse->assertRedirect(route('account.index'));
        $cancelResponse->assertSessionHas('success');
    }

    public function test_pricing_page_displays_all_four_hybrid_tiers_for_dodo(): void
    {
        config([
            'services.dodo.products.sprint' => 'pdt_test_sprint',
            'services.dodo.products.annual' => 'pdt_test_annual',
        ]);

        $response = $this->get(route('pricing'));

        $response->assertStatus(200);
        $response->assertSee('Pricing Plans');
        $response->assertSee('Dodo Payments');
        $response->assertSee('Free Forever');
        $response->assertDontSee('Single Template Pass');
        $response->assertSee('14-Day Career Sprint');
        $response->assertSee('$6.99');
        $response->assertSee('Annual Career Pass');
        $response->assertSee('$29');
        $response->assertSee('data-product-id="pdt_test_sprint"', false);
        $response->assertSee('data-product-id="pdt_test_annual"', false);
        $response->assertSee('onclick="startPlanCheckout(this)"', false);
    }

    public function test_annual_pass_grants_pro_templates_and_ats_access(): void
    {
        $user = User::factory()->create([
            'is_pro' => true,
            'subscription_plan' => 'annual',
            'pro_expires_at' => now()->addYear(),
        ]);

        $this->assertTrue($user->isPro());
        $this->assertTrue($user->hasActiveProPeriod());
        $this->assertTrue($user->hasAtsAccess());
        $this->assertTrue($user->canDownloadTemplate('executive'));
    }
}
