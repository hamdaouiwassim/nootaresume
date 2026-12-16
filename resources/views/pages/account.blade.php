@extends('layouts.app')

@section('title', 'Account Settings — NootaResume')
@section('robots', 'noindex, nofollow')
@section('page_name', 'account')

@section('content')
  <style>
    .settings.account-cards {
      display: flex;
      flex-wrap: wrap;
      gap: 24px;
      align-items: stretch;
      max-width: 100%;
      width: 100%;
    }
    .settings.account-cards > .settings-card {
      flex: 1 1 440px;
      min-width: 0;
      display: flex;
      flex-direction: column;
    }
    .settings.account-cards > .settings-card > form.form {
      display: flex;
      flex-direction: column;
      flex: 1;
    }
    .settings.account-cards .card-actions {
      margin-top: auto;
      padding-top: 20px;
      display: flex;
      gap: 12px;
      align-items: center;
      flex-wrap: wrap;
    }
    @media (max-width: 640px) {
      .settings.account-cards > .settings-card {
        flex: 1 1 100%;
      }
    }
  </style>

  <main class="container page" style="min-height: 80vh; padding-top: 36px; padding-bottom: 64px;">
    <div class="page-head" style="margin-bottom: 28px;">
      <div>
        <h1 style="font-size: 28px; margin-bottom: 4px;">Account Settings</h1>
        <p class="muted">Member since {{ $user->created_at->format('F Y') }}</p>
      </div>
    </div>

    <div class="settings account-cards">
      <!-- Profile Card -->
      <section class="card settings-card" style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 28px;">
        <h2 style="font-size: 20px; margin: 0 0 6px;">Profile</h2>
        <p class="muted" style="margin: 0 0 20px;">Your personal account information.</p>
        
        <form action="{{ route('account.profile') }}" method="POST" class="form">
          @csrf
          @method('PUT')

          <div class="grid-2">
            <div class="field">
              <label for="name">Full name</label>
              <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required>
            </div>
            <div class="field">
              <label for="email">Email</label>
              <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required>
            </div>
          </div>

          <div class="field" style="margin-top: 14px;">
            <label for="bio">Professional Bio</label>
            <textarea id="bio" name="bio" rows="3" placeholder="Tell employers about your career journey and strengths..." style="width: 100%; border: 1px solid #d1d5db; border-radius: 8px; padding: 10px; font-family: inherit;">{{ old('bio', $user->candidate?->bio) }}</textarea>
          </div>

          <div class="grid-2" style="margin-top: 14px;">
            <div class="field">
              <label for="linkedin_url">LinkedIn URL</label>
              <input id="linkedin_url" name="linkedin_url" type="url" placeholder="https://linkedin.com/in/yourprofile" value="{{ old('linkedin_url', $user->candidate?->linkedin_url) }}">
            </div>
            <div class="field">
              <label for="portfolio_url">Portfolio URL</label>
              <input id="portfolio_url" name="portfolio_url" type="url" placeholder="https://yourportfolio.com" value="{{ old('portfolio_url', $user->candidate?->portfolio_url) }}">
            </div>
          </div>

          <div class="card-actions">
            <button type="submit" class="btn btn-secondary">Save profile</button>
          </div>
        </form>
      </section>

      <!-- Subscription & Plan Card -->
      <section class="card settings-card" style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 28px;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 6px;">
          <h2 style="font-size: 20px; margin: 0;">Subscription &amp; Billing</h2>
          @if($user->isPro())
            <span style="background: #ecfdf5; border: 1px solid #a7f3d0; color: #047857; font-size: 11px; font-weight: 700; padding: 3px 10px; border-radius: 9999px; text-transform: uppercase; letter-spacing: 0.05em;">Pro Active</span>
          @else
            <span style="background: #f1f5f9; border: 1px solid #e2e8f0; color: #475569; font-size: 11px; font-weight: 700; padding: 3px 10px; border-radius: 9999px; text-transform: uppercase; letter-spacing: 0.05em;">Free Plan</span>
          @endif
        </div>
        <p class="muted" style="margin: 0 0 20px;">Manage your membership, billing cycle, and template permissions.</p>

        @if($user->isPro() || !empty($user->unlocked_template_slugs))
          <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 18px; margin-bottom: 20px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
              <span style="font-size: 14px; font-weight: 600; color: #1e293b;">
                @if($user->has_lifetime_access || $user->subscription_plan === 'lifetime')
                  Lifetime Career Pass (Permanent Access)
                @elseif($user->hasActiveSprint())
                  14-Day Career Sprint (Active)
                @elseif($user->subscription_plan === 'annual')
                  Annual Career Pass (Active)
                @elseif($user->subscription_plan === 'monthly')
                  Professional Monthly Plan ($9/month)
                @elseif(!empty($user->unlocked_template_slugs))
                  Single Template Passes
                @else
                  Pro Plan Active
                @endif
              </span>
              <span style="font-size: 13px; color: #10b981; font-weight: 600;">
                @if($user->has_lifetime_access || $user->hasActiveSprint() || $user->is_pro)
                  All Templates &amp; ATS Unlocked
                @else
                  {{ count($user->unlocked_template_slugs ?? []) }} Custom Design(s) Unlocked
                @endif
              </span>
            </div>
            <p style="font-size: 13px; color: #64748b; margin: 0 0 8px;">
              @if($user->has_lifetime_access || $user->subscription_plan === 'lifetime')
                You have permanent lifetime access. Unlimited PDF downloads forever.
              @elseif($user->sprint_expires_at && $user->hasActiveSprint())
                Current Career Sprint ends on <strong>{{ $user->sprint_expires_at->format('F j, Y g:i A') }}</strong>. Never auto-renews.
              @elseif($user->pro_expires_at)
                Current billing period ends on <strong>{{ $user->pro_expires_at->format('F j, Y') }}</strong>.
              @else
                Active access managed securely via Dodo Payments.
              @endif
            </p>
            <div style="font-size: 12.5px; color: #475569; display: flex; flex-wrap: wrap; gap: 8px 16px; align-items: center; margin-top: 10px; padding-top: 10px; border-top: 1px solid #e2e8f0;">
              <span><strong>AI Credits:</strong> {{ $user->ai_credits ?? 3 }} remaining</span>
              @if(!empty($user->unlocked_template_slugs))
                <span style="display: inline-flex; flex-wrap: wrap; align-items: center; gap: 6px;">
                  <strong>Unlocked:</strong>
                  @foreach($user->unlocked_template_slugs as $slug)
                    <span style="display: inline-block; padding: 2px 8px; border-radius: 999px; background: #e0e7ff; color: #3730a3; font-size: 11.5px; font-weight: 600;">{{ ucwords(str_replace('-', ' ', $slug)) }}</span>
                  @endforeach
                </span>
              @endif
            </div>
          </div>

          <div class="card-actions">
            @if((!empty($user->dodo_subscription_id) || !empty($user->paddle_subscription_id)) && $user->subscription_plan !== 'lifetime')
              <form action="{{ route('billing.cancel') }}" method="POST" onsubmit="return confirm('Are you sure you want to cancel your recurring subscription? You will retain access until the end of your billing cycle.');">
                @csrf
                <button type="submit" class="btn btn-secondary btn-sm" style="color: #ef4444; border-color: #fca5a5;">Cancel Subscription</button>
              </form>
            @endif
            <button type="button" onclick="openPaywallModal()" class="btn btn-primary btn-sm" style="background: #4f46e5; color: #ffffff;">Add Sprint or Annual Pass</button>
            <a href="{{ route('pricing') }}" class="btn btn-ghost btn-sm">View All Passes</a>
          </div>
        @else
          <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 18px; margin-bottom: 20px;">
            <p style="font-size: 14px; color: #334155; margin: 0; line-height: 1.5;">
              You are currently on the <strong>Free Plan</strong> with the standard Classic Minimal template ({{ 1 - min(1, $user->free_downloads_used) }} free export remaining) and <strong>{{ $user->ai_credits ?? 3 }} AI credits</strong>. Unlock a single template, a 14-day sprint, or an annual all-access pass.
            </p>
          </div>

          <div class="card-actions">
            <button type="button" onclick="openPaywallModal()" class="btn btn-primary btn-sm" style="background: #4f46e5; color: #ffffff;">Unlock Passes</button>
            <a href="{{ route('pricing') }}" class="btn btn-ghost btn-sm">View All Passes</a>
          </div>
        @endif

        <x-checkout-modal />
      </section>

      <!-- Password Card -->
      <section class="card settings-card" style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 28px;">
        <h2 style="font-size: 20px; margin: 0 0 6px;">Security</h2>
        @if($user->password)
          <p class="muted" style="margin: 0 0 20px;">Update your password to keep your account secure.</p>
        @else
          <p class="muted" style="margin: 0 0 20px;">
            You registered via <strong>{{ ucfirst($user->oauth_provider ?: 'Social OAuth') }}</strong> and have no password set. Create one below to enable email &amp; password sign-in.
          </p>
        @endif
        
        <form action="{{ route('account.password') }}" method="POST" class="form">
          @csrf
          @method('PUT')

          @if($user->password)
            <div class="field">
              <label for="current_password">Current password</label>
              <input id="current_password" name="current_password" type="password" required>
            </div>
          @endif

          <div class="grid-2">
            <div class="field">
              <label for="password">{{ $user->password ? 'New password' : 'Create password' }}</label>
              <input id="password" name="password" type="password" required minlength="6">
            </div>
            <div class="field">
              <label for="password_confirmation">Confirm password</label>
              <input id="password_confirmation" name="password_confirmation" type="password" required>
            </div>
          </div>
          <div class="card-actions">
            <button type="submit" class="btn btn-secondary">
              {{ $user->password ? 'Update password' : 'Set password' }}
            </button>
          </div>
        </form>
      </section>

      <!-- Delete Account Card -->
      <section class="card settings-card" style="background: #ffffff; border: 1px solid #fee2e2; border-radius: 12px; padding: 28px;">
        <h2 style="font-size: 20px; color: #dc2626; margin: 0 0 6px;">Danger Zone</h2>
        <p class="muted" style="margin: 0 0 20px;">Permanently delete your account and all associated resumes.</p>
        
        <form action="{{ route('account.destroy') }}" method="POST" class="form" onsubmit="return confirm('Are you absolutely sure? This will delete all your resumes permanently.');">
          @csrf
          @method('DELETE')
          <div class="card-actions">
            <button type="submit" class="btn btn-secondary" style="color: #dc2626; border-color: #fecaca;">Delete my account</button>
          </div>
        </form>
      </section>
    </div>
  </main>
@endsection
