<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\DodoPaymentsService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class BillingController extends Controller
{
    public function __construct(
        protected DodoPaymentsService $dodoService = new DodoPaymentsService
    ) {}

    /**
     * Show Dodo Payments checkout page or local sandbox simulator.
     */
    public function checkout(Request $request, string $plan = 'sprint')
    {
        $validPlans = ['single', 'sprint', 'lifetime', 'monthly', 'annual'];
        if (! in_array($plan, $validPlans, true)) {
            $plan = 'sprint';
        }

        /** @var User $user */
        $user = Auth::user();
        $templateSlug = $request->query('template', 'classic-minimal');
        $productId = $this->dodoService->getProductId($plan);

        if ($this->dodoService->isConfigured()) {
            $planDetails = [
                'single' => [
                    'name' => 'NootaResume Single Template Pass',
                    'price' => '$2.99',
                    'interval' => 'One-time payment, lifetime design access',
                ],
                'sprint' => [
                    'name' => 'NootaResume 14-Day Career Sprint',
                    'price' => '$6.99',
                    'interval' => '14-day flat access, never auto-renews',
                ],
                'lifetime' => [
                    'name' => 'NootaResume Lifetime Career Pass',
                    'price' => '$29.00',
                    'interval' => 'One-time payment, permanent access',
                ],
                'monthly' => [
                    'name' => 'NootaResume Pro — Monthly Subscription',
                    'price' => '$9.00',
                    'interval' => 'Billed monthly, cancel anytime',
                ],
                'annual' => [
                    'name' => 'NootaResume Annual Career Pass',
                    'price' => '$29.00',
                    'interval' => '1-year flat access, never auto-renews',
                ],
            ];

            return view('pages.checkout-dodo', [
                'user' => $user,
                'plan' => $plan,
                'templateSlug' => $templateSlug,
                'planDetails' => $planDetails[$plan] ?? $planDetails['sprint'],
                'environment' => $this->dodoService->getEnvironment(),
                'sdkMode' => $this->dodoService->getSdkMode(),
                'productId' => $productId,
            ]);
        }

        // Sandbox / local testing mode when Dodo Payments API key is not configured
        return view('pages.checkout-sandbox', compact('user', 'plan', 'templateSlug'));
    }

    /**
     * Create a live Dodo Payments Checkout Session and return checkout_url JSON for overlay or redirect.
     */
    public function createSession(Request $request)
    {
        $validated = $request->validate([
            'plan' => 'nullable|string|in:single,sprint,lifetime,monthly,annual',
            'product_id' => 'nullable|string|max:120',
            'template_slug' => 'nullable|string|max:120',
        ]);

        /** @var User $user */
        $user = Auth::user();
        $plan = $validated['plan'] ?? $this->dodoService->resolvePlanByProductId($validated['product_id'] ?? null) ?? 'sprint';
        $templateSlug = $validated['template_slug'] ?? null;

        if ($plan === 'single' && (empty($templateSlug) || in_array($templateSlug, ['classic', 'classic-minimal'], true))) {
            return response()->json([
                'error' => 'Please choose a premium template before purchasing a Single Template Pass.',
            ], 422);
        }

        if (! $this->dodoService->isConfigured()) {
            return response()->json([
                'fallback_url' => route('checkout', array_filter([
                    'plan' => $plan,
                    'template' => $templateSlug,
                ])),
            ], 200);
        }

        $returnUrl = route('checkout.success', array_filter([
            'plan' => $plan,
            'template_slug' => $templateSlug,
        ]));

        $session = $this->dodoService->createCheckoutSession(
            $user,
            $plan,
            $returnUrl,
            $templateSlug,
            $validated['product_id'] ?? null
        );

        if (empty($session['checkout_url'])) {
            return response()->json([
                'error' => 'Unable to initialize Dodo Payments checkout session. Verify your DODO_PAYMENTS_API_KEY and DODO_PRODUCT_* settings.',
            ], 422);
        }

        return response()->json([
            'session_id' => $session['session_id'] ?? null,
            'checkout_url' => $session['checkout_url'],
        ]);
    }

    /**
     * Handle successful checkout return.
     */
    public function success(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();
        $plan = $request->query('plan', 'sprint');
        $validPlans = ['single', 'sprint', 'lifetime', 'monthly', 'annual'];
        if (! in_array($plan, $validPlans, true)) {
            $plan = 'sprint';
        }

        $paymentId = $request->query('payment_id') ?: $request->query('transaction_id');
        $subscriptionId = $request->query('subscription_id');
        $customerId = $request->query('customer_id');
        $templateSlug = $request->query('template_slug');

        if (! empty($paymentId)) {
            $user->dodo_payment_id = (string) $paymentId;
        }
        if (! empty($subscriptionId)) {
            $user->dodo_subscription_id = (string) $subscriptionId;
        }
        if (! empty($customerId)) {
            $user->dodo_customer_id = (string) $customerId;
        }

        $user->subscription_plan = $plan;

        if ($plan === 'single') {
            if ($templateSlug) {
                $unlocked = $user->unlocked_template_slugs ?? [];
                if (! in_array($templateSlug, $unlocked, true)) {
                    $unlocked[] = $templateSlug;
                    $user->unlocked_template_slugs = $unlocked;
                }
            }
        } elseif ($plan === 'sprint') {
            $baseTime = ($user->sprint_expires_at && now()->lt($user->sprint_expires_at))
                ? $user->sprint_expires_at
                : now();
            $user->sprint_expires_at = $baseTime->addDays(14);
            $user->ai_credits = (int) $user->ai_credits + 50;
            $user->is_pro = true;
        } elseif ($plan === 'lifetime') {
            $user->has_lifetime_access = true;
            $user->ai_credits = (int) $user->ai_credits + 150;
            $user->is_pro = true;
            $user->pro_expires_at = null;
        } elseif ($plan === 'annual') {
            $baseTime = ($user->pro_expires_at && now()->lt($user->pro_expires_at))
                ? $user->pro_expires_at
                : now();
            $user->pro_expires_at = $baseTime->addYear();
            $user->ai_credits = (int) $user->ai_credits + 150;
            $user->is_pro = true;
        } else {
            $user->is_pro = true;
            $user->pro_expires_at = now()->addMonth();
        }

        $user->save();

        return redirect()->route('resumes.index')
            ->with('success', '🎉 Payment confirmed! Your NootaResume pass and templates are now unlocked.');
    }

    /**
     * Handle cancelled checkout.
     */
    public function cancel()
    {
        return redirect()->route('pricing')
            ->with('info', 'Checkout was cancelled. Your plan remains unchanged.');
    }

    /**
     * Redirect to Dodo Payments Customer Portal if available.
     */
    public function portal(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        if (! empty($user->dodo_customer_id)) {
            $portalUrl = $this->dodoService->getCustomerPortalUrl($user->dodo_customer_id);
            if (! empty($portalUrl)) {
                return redirect()->away($portalUrl);
            }
        }

        return redirect()->route('account.index')
            ->with('info', 'Dodo Payments billing is active. You can manage your pass below.');
    }

    /**
     * Cancel an active Dodo Payments recurring subscription.
     */
    public function cancelSubscription(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        if ($user->subscription_plan === 'lifetime') {
            return redirect()->route('account.index')
                ->with('info', 'Lifetime Pass does not have a recurring subscription to cancel.');
        }

        if (! empty($user->dodo_subscription_id)) {
            $cancelled = $this->dodoService->cancelSubscription($user->dodo_subscription_id);
            if ($cancelled) {
                Log::info("Dodo subscription {$user->dodo_subscription_id} cancelled for user {$user->id}");
            }
        }

        if ($user->pro_expires_at && $user->pro_expires_at->isFuture()) {
            return redirect()->route('account.index')
                ->with('success', 'Your subscription cancellation is confirmed. You will retain Pro access until '.$user->pro_expires_at->format('F j, Y').'.');
        }

        $user->is_pro = false;
        $user->save();

        return redirect()->route('account.index')
            ->with('success', 'Your subscription has been cancelled.');
    }

    /**
     * Handle incoming Dodo Payments webhooks on `/webhook/dodo`.
     */
    public function webhook(Request $request)
    {
        $rawPayload = $request->getContent();
        $webhookId = $request->header('webhook-id');
        $webhookTimestamp = $request->header('webhook-timestamp');
        $signatureHeader = $request->header('webhook-signature');

        if (! $this->dodoService->verifyWebhookSignature($rawPayload, $webhookId, $webhookTimestamp, $signatureHeader)) {
            Log::error('Dodo webhook signature verification failed.');

            return response()->json(['error' => 'Invalid Dodo webhook signature'], 400);
        }

        $payload = json_decode($rawPayload, true);
        if (! $payload) {
            return response()->json(['error' => 'Invalid JSON payload'], 400);
        }

        $eventType = $payload['type'] ?? $payload['event_type'] ?? '';
        $data = $payload['data'] ?? [];

        Log::info("Received Dodo webhook event: {$eventType}");

        switch ($eventType) {
            case 'payment.succeeded':
            case 'checkout.session.completed':
                $this->handlePaymentSucceeded($data);
                break;

            case 'subscription.active':
            case 'subscription.renewed':
                $this->handleSubscriptionActive($data);
                break;

            case 'subscription.updated':
                $this->handleSubscriptionUpdated($data);
                break;

            case 'subscription.cancelled':
            case 'subscription.expired':
                $this->handleSubscriptionCancelled($data);
                break;

            default:
                Log::info("Unhandled Dodo webhook event type: {$eventType}");
                break;
        }

        return response()->json(['received' => true]);
    }

    protected function handlePaymentSucceeded(array $data): void
    {
        $metadata = $data['metadata'] ?? [];
        $userId = $metadata['user_id'] ?? null;
        $customerId = $data['customer']['customer_id'] ?? $data['customer_id'] ?? null;
        $customerEmail = $data['customer']['email'] ?? null;

        $user = $userId ? User::find($userId) : null;
        if (! $user && $customerId) {
            $user = User::where('dodo_customer_id', $customerId)->first();
        }
        if (! $user && $customerEmail) {
            $user = User::where('email', $customerEmail)->first();
        }

        if (! $user) {
            return;
        }

        $plan = $metadata['plan'] ?? null;
        if (! $plan && ! empty($data['product_cart'][0]['product_id'])) {
            $plan = $this->dodoService->resolvePlanByProductId($data['product_cart'][0]['product_id']);
        }
        $plan = $plan ?: 'sprint';

        $user->is_pro = true;
        $user->subscription_plan = $plan;

        if (! empty($customerId)) {
            $user->dodo_customer_id = (string) $customerId;
        }
        if (! empty($data['subscription_id'])) {
            $user->dodo_subscription_id = (string) $data['subscription_id'];
        }
        if (! empty($data['payment_id'])) {
            $user->dodo_payment_id = (string) $data['payment_id'];
        }

        if ($plan === 'single') {
            $slug = $metadata['template_slug'] ?? null;
            if ($slug) {
                $unlocked = $user->unlocked_template_slugs ?? [];
                if (! in_array($slug, $unlocked, true)) {
                    $unlocked[] = $slug;
                    $user->unlocked_template_slugs = $unlocked;
                }
            }
        } elseif ($plan === 'sprint') {
            $baseTime = ($user->sprint_expires_at && now()->lt($user->sprint_expires_at))
                ? $user->sprint_expires_at
                : now();
            $user->sprint_expires_at = $baseTime->addDays(14);
            $user->ai_credits = (int) $user->ai_credits + 50;
        } elseif ($plan === 'lifetime') {
            $user->has_lifetime_access = true;
            $user->ai_credits = (int) $user->ai_credits + 150;
            $user->pro_expires_at = null;
        } elseif ($plan === 'annual') {
            $baseTime = ($user->pro_expires_at && now()->lt($user->pro_expires_at))
                ? $user->pro_expires_at
                : now();
            $user->pro_expires_at = $baseTime->addYear();
            $user->ai_credits = (int) $user->ai_credits + 150;
        } else {
            $user->pro_expires_at = now()->addMonth();
        }

        $user->save();
        Log::info("Pro activated via Dodo payment for User ID {$user->id} ({$plan})");
    }

    protected function handleSubscriptionActive(array $data): void
    {
        $metadata = $data['metadata'] ?? [];
        $userId = $metadata['user_id'] ?? null;
        $customerId = $data['customer']['customer_id'] ?? $data['customer_id'] ?? null;
        $subscriptionId = $data['subscription_id'] ?? $data['id'] ?? null;

        $user = $userId ? User::find($userId) : null;
        if (! $user && $customerId) {
            $user = User::where('dodo_customer_id', $customerId)->first();
        }
        if (! $user && $subscriptionId) {
            $user = User::where('dodo_subscription_id', $subscriptionId)->first();
        }

        if ($user) {
            $plan = $metadata['plan'] ?? 'monthly';
            $user->is_pro = true;
            $user->subscription_plan = $plan;
            if ($subscriptionId) {
                $user->dodo_subscription_id = (string) $subscriptionId;
            }
            if ($customerId) {
                $user->dodo_customer_id = (string) $customerId;
            }
            if (! empty($data['next_billing_date'])) {
                $user->pro_expires_at = Carbon::parse($data['next_billing_date']);
            } elseif ($plan !== 'lifetime' && empty($user->pro_expires_at)) {
                $user->pro_expires_at = $plan === 'annual' ? now()->addYear() : now()->addMonth();
            }
            $user->save();
        }
    }

    protected function handleSubscriptionUpdated(array $data): void
    {
        $subscriptionId = $data['subscription_id'] ?? $data['id'] ?? null;
        $customerId = $data['customer']['customer_id'] ?? $data['customer_id'] ?? null;

        $user = $subscriptionId ? User::where('dodo_subscription_id', $subscriptionId)->first() : null;
        if (! $user && $customerId) {
            $user = User::where('dodo_customer_id', $customerId)->first();
        }

        if ($user && $user->subscription_plan !== 'lifetime') {
            $status = $data['status'] ?? 'active';
            if (in_array($status, ['active', 'trialing'], true)) {
                $user->is_pro = true;
                if (! empty($data['next_billing_date'])) {
                    $user->pro_expires_at = Carbon::parse($data['next_billing_date']);
                }
            } elseif (in_array($status, ['cancelled', 'canceled', 'expired', 'on_hold'], true)) {
                if (! empty($data['next_billing_date'])) {
                    $endsAt = Carbon::parse($data['next_billing_date']);
                    if ($endsAt->isPast()) {
                        $user->is_pro = false;
                    }
                    $user->pro_expires_at = $endsAt;
                } else {
                    $user->is_pro = false;
                }
            }
            $user->save();
        }
    }

    protected function handleSubscriptionCancelled(array $data): void
    {
        $subscriptionId = $data['subscription_id'] ?? $data['id'] ?? null;
        $customerId = $data['customer']['customer_id'] ?? $data['customer_id'] ?? null;

        $user = $subscriptionId ? User::where('dodo_subscription_id', $subscriptionId)->first() : null;
        if (! $user && $customerId) {
            $user = User::where('dodo_customer_id', $customerId)->first();
        }

        if ($user && $user->subscription_plan !== 'lifetime') {
            $nextBilling = $data['next_billing_date'] ?? $data['expires_at'] ?? null;
            if (! empty($nextBilling)) {
                $endsAt = Carbon::parse($nextBilling);
                if ($endsAt->isPast()) {
                    $user->is_pro = false;
                }
                $user->pro_expires_at = $endsAt;
            } else {
                $user->is_pro = false;
                $user->pro_expires_at = now();
            }

            $user->save();
            Log::info("Dodo subscription cancelled for User ID {$user->id}");
        }
    }
}
