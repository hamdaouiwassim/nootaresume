@extends('layouts.app')

@section('title', 'Forgot Password — NootaResume')
@section('robots', 'noindex, nofollow')
@section('page_name', 'forgot-password')

@section('content')
  <main class="auth" style="padding: 48px 20px 64px;">
    <div class="auth-card">
      <h1 style="font-size: 26px; font-weight: 700; margin-bottom: 6px;">Reset your password</h1>
      <p class="muted" style="margin-bottom: 24px;">Enter the email associated with your account, and we'll send you a password reset link.</p>

      @if(session('status'))
        <div style="background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; padding: 12px 14px; border-radius: 8px; font-size: 13.5px; margin-bottom: 18px;">
          ✓ {{ session('status') }}
        </div>
      @endif

      @if($errors->any())
        <div style="background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 10px 14px; border-radius: 8px; font-size: 13.5px; margin-bottom: 16px;">
          {{ $errors->first() }}
        </div>
      @endif

      <form action="{{ route('password.email') }}" method="POST" class="form">
        @csrf

        <div class="field">
          <label for="email">Account email</label>
          <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus placeholder="you@example.com">
        </div>

        <button type="submit" class="btn btn-primary btn-block btn-lg" style="margin-top: 10px;">Send reset link</button>
      </form>

      <div style="text-align: center; margin-top: 24px; padding-top: 20px; border-top: 1px solid #f1f5f9;">
        <a href="{{ route('login') }}" style="color: #64748b; font-size: 13.5px; text-decoration: none; display: inline-flex; align-items: center; gap: 4px;">
          &larr; Return to log in
        </a>
      </div>
    </div>
  </main>
@endsection
