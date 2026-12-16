<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\DodoPaymentsService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class DodoWebhookController extends Controller
{
    public function __construct(
        protected DodoPaymentsService $dodoService = new DodoPaymentsService
    ) {}

    public function handle(Request $request)
    {
        $secret = config('services.dodo.webhook_secret');
        if (empty($secret) || ! $this->dodoService->verifyWebhookSignature(
            $request->getContent(),
            $request->header('webhook-id'),
            $request->header('webhook-timestamp'),
            $request->header('webhook-signature')
        )) {
            Log::warning('Dodo webhook: Invalid Standard Webhooks signature rejected.');

            return response()->json(['error' => 'Invalid signature'], 403);
        }

        $payload = $request->all();
        $eventType = $payload['type'] ?? $payload['event_type'] ?? null;
        $data = $payload['data'] ?? [];

        if (in_array($eventType, ['payment.succeeded', 'checkout.session.completed'], true)) {
            return $this->handlePaymentSucceeded($data, $payload);
        }

        if (in_array($eventType, ['subscription.active', 'subscription.renewed'], true)) {
            $this->handleSubscriptionActive($data);

            return response()->json(['status' => 'success'], 200);
        }

        if (in_array($eventType, ['subscription.cancelled', 'subscription.expired'], true)) {
            $this->handleSubscriptionCancelled($data);

            return response()->json(['status' => 'success'], 200);
        }

        return response()->json(['status' => 'ignored'], 200);
    }

    protected function handlePaymentSucceeded(array $data, array $payload)
    {
        $metadata = $data['metadata'] ?? [];
        $userId = $metadata['user_id'] ?? null;
        $customerId = $data['customer']['customer_id'] ?? $data['customer_id'] ?? null;
        $customerEmail = $data['customer']['email'] ?? null;

        $user = null;
        if ($userId) {
            $user = User::find($userId);
        } elseif ($customerId) {
            $user = User::where('dodo_customer_id', $customerId)->first();
        } elseif ($customerEmail) {
            $user = User::where('email', $customerEmail)->first();
        }

        if (! $userId && ! $user) {
            Log::warning('Dodo webhook: Missing user_id in metadata', $payload);

            return response()->json(['status' => 'missing_user_id'], 200);
        }

        if (! $user) {
            Log::warning("Dodo webhook: User ID {$userId} not found.");

            return response()->json(['status' => 'user_not_found'], 404);
        }

        $cartItems = $data['product_cart'] ?? [];
        if (empty($cartItems) && ! empty($data['product_id'])) {
            $cartItems = [['product_id' => $data['product_id'], 'quantity' => 1]];
        }

        $provisioned = false;
        foreach ($cartItems as $item) {
            $productId = $item['product_id'] ?? '';
            $plan = $this->dodoService->resolvePlanByProductId($productId);

            if ($plan) {
                $this->applyPlanEntitlements($user, $plan, $metadata['template_slug'] ?? null);
                $provisioned = true;
            }
        }

        if (! $provisioned && ! empty($metadata['plan'])) {
            $this->applyPlanEntitlements($user, (string) $metadata['plan'], $metadata['template_slug'] ?? null);
        }

        if (! empty($customerId)) {
            $user->dodo_customer_id = (string) $customerId;
        }
        if (! empty($data['payment_id'])) {
            $user->dodo_payment_id = (string) $data['payment_id'];
        }
        if (! empty($data['subscription_id'])) {
            $user->dodo_subscription_id = (string) $data['subscription_id'];
        }

        $user->save();

        Log::info("Dodo webhook: Provisioned entitlements for User ID {$user->id}");

        return response()->json(['status' => 'success'], 200);
    }

    protected function applyPlanEntitlements(User $user, string $plan, ?string $templateSlug = null): void
    {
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
            $user->subscription_plan = 'sprint';
        } elseif ($plan === 'lifetime') {
            $user->has_lifetime_access = true;
            $user->ai_credits = (int) $user->ai_credits + 150;
            $user->is_pro = true;
            $user->pro_expires_at = null;
            $user->subscription_plan = 'lifetime';
        } elseif ($plan === 'annual') {
            $baseTime = ($user->pro_expires_at && now()->lt($user->pro_expires_at))
                ? $user->pro_expires_at
                : now();
            $user->is_pro = true;
            $user->subscription_plan = 'annual';
            $user->pro_expires_at = $baseTime->addYear();
            $user->ai_credits = (int) $user->ai_credits + 150;
        } elseif ($plan === 'monthly') {
            $user->is_pro = true;
            $user->subscription_plan = 'monthly';
            $user->pro_expires_at = now()->addMonth();
        }
    }

    protected function handleSubscriptionActive(array $data): void
    {
        $metadata = $data['metadata'] ?? [];
        $userId = $metadata['user_id'] ?? null;
        $customerId = $data['customer']['customer_id'] ?? $data['customer_id'] ?? null;
        $subscriptionId = $data['subscription_id'] ?? $data['id'] ?? null;

        $user = $userId ? User::find($userId) : null;
        if (! $user && $subscriptionId) {
            $user = User::where('dodo_subscription_id', $subscriptionId)->first();
        }
        if (! $user && $customerId) {
            $user = User::where('dodo_customer_id', $customerId)->first();
        }

        if (! $user) {
            return;
        }

        $plan = $metadata['plan']
            ?? $this->dodoService->resolvePlanByProductId($data['product_id'] ?? null)
            ?? 'monthly';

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
        }
    }
}
