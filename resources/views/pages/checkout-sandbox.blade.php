@extends('layouts.app')

@section('title', 'Complete Your Order — NootaResume Pro')
@section('robots', 'noindex, nofollow')
@section('page_name', 'checkout')

@push('styles')
<style>
  .checkout-container {
    max-width: 820px;
    margin: 50px auto 90px;
    padding: 0 20px;
  }
  .checkout-grid {
    display: grid;
    grid-template-columns: 1fr 340px;
    gap: 32px;
    align-items: start;
  }
  @media (max-width: 768px) {
    .checkout-grid {
      grid-template-columns: 1fr;
    }
  }
  .checkout-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    padding: 32px;
    box-shadow: 0 4px 20px -4px rgba(0,0,0,0.05);
  }
  .summary-card {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    padding: 28px;
  }
  .badge-sandbox {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 10px;
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    color: #1e40af;
    font-size: 11.5px;
    font-weight: 700;
    border-radius: 9999px;
    margin-bottom: 16px;
  }
</style>
@endpush

@section('content')
@php
  $labels = [
    'single' => ['name' => 'Single Template Pass', 'price' => '$2.99'],
    'sprint' => ['name' => '14-Day Career Sprint', 'price' => '$6.99'],
    'lifetime' => ['name' => 'Lifetime Career Pass', 'price' => '$29.00'],
    'annual' => ['name' => 'Annual Career Pass (1 Year)', 'price' => '$29.00'],
    'monthly' => ['name' => 'Monthly Subscription', 'price' => '$9.00'],
  ];
  $currentPlan = $labels[$plan] ?? $labels['sprint'];
@endphp
<main>
  <div class="checkout-container">
    <div class="checkout-grid">
      <!-- Payment Details Card -->
      <div class="checkout-card">
        <div class="badge-sandbox">
          <x-icon name="shield-check" size="14" />
          <span>Dodo Payments Sandbox Simulator</span>
        </div>

        <h1 style="font-size: 24px; font-weight: 800; margin-bottom: 8px; color: #0f172a;">Upgrade to NootaResume Pro</h1>
        <p style="font-size: 14px; color: #64748b; margin-bottom: 24px;">Unlock all 35+ resume templates, AI enhancements, ATS analysis, and vector PDF exports.</p>

        <form action="{{ route('checkout.success') }}" method="GET">
          <input type="hidden" name="plan" value="{{ $plan }}">
          <input type="hidden" name="payment_id" value="pay_sim_{{ uniqid() }}">
          @if(!empty($templateSlug))
            <input type="hidden" name="template_slug" value="{{ $templateSlug }}">
          @endif

          <div style="margin-bottom: 20px;">
            <label style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">Customer Account</label>
            <input type="text" value="{{ $user->name }} ({{ $user->email }})" disabled style="width: 100%; padding: 10px 14px; border: 1px solid #e2e8f0; border-radius: 8px; background: #f8fafc; font-size: 14px; color: #475569;">
          </div>

          <div style="margin-bottom: 20px;">
            <label style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">Gateway Status</label>
            <div style="border: 1px solid #cbd5e1; border-radius: 8px; padding: 12px 14px; background: #ffffff; display: flex; align-items: center; justify-content: space-between;">
              <div style="display: flex; align-items: center; gap: 10px;">
                <x-icon name="credit-card" size="24" style="color: #2563eb;" />
                <span style="font-size: 13.5px; font-weight: 500; color: #1e293b;">Dodo Payments Simulation Mode</span>
              </div>
              <span style="font-size: 12px; color: #2563eb; font-weight: 600;">Sandbox Ready</span>
            </div>
            <p style="font-size: 12px; color: #64748b; margin-top: 6px;">
              Add <code>DODO_PAYMENTS_API_KEY</code>, <code>DODO_PAYMENTS_WEBHOOK_SECRET</code>, and <code>DODO_PRODUCT_*</code> in <code>.env</code> to activate live Dodo Payments Checkout.
            </p>
          </div>

          <button type="submit" class="btn btn-primary btn-block btn-lg" style="background: #2563eb; color: #fff; font-weight: 600; border-radius: 8px; padding: 12px 20px; font-size: 15px; cursor: pointer; box-shadow: 0 4px 14px rgba(37,99,235,0.35);">
            Confirm &amp; Activate Pass (Test)
          </button>

          <div style="text-align: center; margin-top: 14px;">
            <a href="{{ route('pricing') }}" style="font-size: 13px; color: #64748b; text-decoration: none;">&larr; Return to pricing plans</a>
          </div>
        </form>
      </div>

      <!-- Order Summary Card -->
      <div class="summary-card">
        <h3 style="font-size: 16px; font-weight: 700; color: #0f172a; margin-bottom: 16px;">Order Summary</h3>

        <div style="display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 12px;">
          <span style="font-size: 14px; font-weight: 600; color: #1e293b;">
            {{ $currentPlan['name'] }}
          </span>
          <span style="font-size: 16px; font-weight: 800; color: #0f172a;">
            {{ $currentPlan['price'] }}
          </span>
        </div>

        <ul style="list-style: none; padding: 0; margin: 16px 0 20px; display: flex; flex-direction: column; gap: 10px; font-size: 13px; color: #475569;">
          <li style="display: flex; gap: 8px; align-items: center;">
            <span style="color: #2563eb; font-weight: bold;">✓</span> 35+ premium CV templates
          </li>
          <li style="display: flex; gap: 8px; align-items: center;">
            <span style="color: #2563eb; font-weight: bold;">✓</span> Unlimited resume creation
          </li>
          <li style="display: flex; gap: 8px; align-items: center;">
            <span style="color: #2563eb; font-weight: bold;">✓</span> Unbranded ATS vector PDF exports
          </li>
          <li style="display: flex; gap: 8px; align-items: center;">
            <span style="color: #2563eb; font-weight: bold;">✓</span> Live ATS optimization checker
          </li>
        </ul>

        <div style="border-top: 1px solid #e2e8f0; padding-top: 14px; display: flex; justify-content: space-between; align-items: baseline;">
          <span style="font-size: 14px; font-weight: 700; color: #0f172a;">Total Due</span>
          <span style="font-size: 20px; font-weight: 800; color: #2563eb;">
            {{ $currentPlan['price'] }}
          </span>
        </div>
      </div>
    </div>
  </div>
</main>
@endsection
