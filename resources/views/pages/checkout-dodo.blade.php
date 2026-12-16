@extends('layouts.app')

@section('title', 'Complete Your Order — NootaResume Pro')
@section('robots', 'noindex, nofollow')
@section('page_name', 'checkout')

@push('styles')
<style>
  .checkout-container {
    max-width: 860px;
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
    padding: 36px 32px;
    box-shadow: 0 4px 20px -4px rgba(0,0,0,0.05);
  }
  .summary-card {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    padding: 28px;
  }
  .badge-dodo {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 12px;
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    color: #1e40af;
    font-size: 12px;
    font-weight: 700;
    border-radius: 9999px;
    margin-bottom: 16px;
  }
  .btn-dodo {
    background: #2563eb;
    color: #ffffff;
    font-weight: 600;
    border: none;
    border-radius: 10px;
    padding: 14px 24px;
    font-size: 16px;
    cursor: pointer;
    width: 100%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    box-shadow: 0 4px 14px rgba(37,99,235,0.35);
    transition: all 0.2s ease;
  }
  .btn-dodo:hover {
    background: #1d4ed8;
    transform: translateY(-1px);
    box-shadow: 0 6px 18px rgba(37,99,235,0.45);
  }
</style>
@endpush

@section('content')
<main>
  <div class="checkout-container">
    <div class="checkout-grid">
      <!-- Checkout Main Card -->
      <div class="checkout-card">
        <div class="badge-dodo">
          <x-icon name="shield-check" size="14" />
          <span>Secure Dodo Payments Checkout</span>
        </div>

        <h1 style="font-size: 26px; font-weight: 800; margin-bottom: 8px; color: #0f172a;">Upgrade to NootaResume Pro</h1>
        <p style="font-size: 14px; color: #64748b; margin-bottom: 24px;">
          Unlock all 35+ modern CV templates, AI bullet enhancements, ATS analysis, and vector PDF exports.
        </p>

        <!-- Account Confirmation -->
        <div style="margin-bottom: 20px;">
          <label style="display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px;">
            Purchasing Account
          </label>
          <input type="text" value="{{ $user->name }} ({{ $user->email }})" disabled style="width: 100%; padding: 10px 14px; border: 1px solid #e2e8f0; border-radius: 8px; background: #f8fafc; font-size: 14px; color: #475569;">
        </div>

        <!-- Selected Plan Card -->
        <div style="border: 1px solid #e2e8f0; border-radius: 12px; padding: 18px 20px; background: #f8fafc; margin-bottom: 24px;">
          <div style="display: flex; justify-content: space-between; align-items: center;">
            <div>
              <div style="font-weight: 700; font-size: 15px; color: #0f172a;">{{ $planDetails['name'] }}</div>
              <div style="font-size: 12.5px; color: #64748b; margin-top: 2px;">{{ $planDetails['interval'] }}</div>
            </div>
            <div style="font-size: 20px; font-weight: 800; color: #2563eb;">
              {{ $planDetails['price'] }}
            </div>
          </div>
        </div>

        <!-- Launch Dodo Payments Checkout -->
        <button id="openDodoCheckoutBtn" class="btn-dodo" type="button" onclick="openDodoCheckout(@js($productId ?: $plan), @js($templateSlug ?? ''))">
          <x-icon name="credit-card" size="18" />
          <span>Pay Securely with Dodo Payments</span>
        </button>

        <p style="font-size: 12.5px; color: #94a3b8; text-align: center; margin-top: 14px;">
          Dodo Payments is our Merchant of Record. Payments are encrypted with 256-bit SSL.
        </p>

        <div style="text-align: center; margin-top: 16px;">
          <a href="{{ route('pricing') }}" style="font-size: 13px; color: #64748b; text-decoration: none;">&larr; Choose a different plan</a>
        </div>
      </div>

      <!-- Order Summary Card -->
      <div class="summary-card">
        <h3 style="font-size: 16px; font-weight: 700; color: #0f172a; margin-bottom: 16px;">Order Summary</h3>

        <div style="display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 12px;">
          <span style="font-size: 14px; font-weight: 600; color: #1e293b;">
            {{ $planDetails['name'] }}
          </span>
          <span style="font-size: 16px; font-weight: 800; color: #0f172a;">
            {{ $planDetails['price'] }}
          </span>
        </div>

        <ul style="list-style: none; padding: 0; margin: 16px 0 20px; display: flex; flex-direction: column; gap: 10px; font-size: 13px; color: #475569;">
          <li style="display: flex; gap: 8px; align-items: center;">
            <span style="color: #2563eb; font-weight: bold;">✓</span> ATS-ready vector PDF exports
          </li>
          <li style="display: flex; gap: 8px; align-items: center;">
            <span style="color: #2563eb; font-weight: bold;">✓</span> Unlimited resume tailoring
          </li>
          <li style="display: flex; gap: 8px; align-items: center;">
            <span style="color: #2563eb; font-weight: bold;">✓</span> Instant entitlement activation
          </li>
        </ul>

        <div style="border-top: 1px solid #e2e8f0; padding-top: 14px; display: flex; justify-content: space-between; align-items: baseline;">
          <span style="font-size: 14px; font-weight: 700; color: #0f172a;">Total Due</span>
          <span style="font-size: 20px; font-weight: 800; color: #2563eb;">
            {{ $planDetails['price'] }}
          </span>
        </div>
      </div>
    </div>
  </div>
</main>
@endsection

