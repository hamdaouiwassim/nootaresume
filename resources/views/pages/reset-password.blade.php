@extends('layouts.app')

@section('title', 'Set New Password — NootaResume')
@section('robots', 'noindex, nofollow')
@section('page_name', 'reset-password')

@section('content')
  <main class="auth" style="padding: 48px 20px 64px;">
    <div class="auth-card">
      <h1 style="font-size: 26px; font-weight: 700; margin-bottom: 6px;">Set new password</h1>
      <p class="muted" style="margin-bottom: 24px;">Please create a secure password of at least 6 characters.</p>

      @if($errors->any())
        <div style="background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 10px 14px; border-radius: 8px; font-size: 13.5px; margin-bottom: 16px;">
          {{ $errors->first() }}
        </div>
      @endif

      <form action="{{ route('password.update') }}" method="POST" class="form">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div class="field">
          <label for="email">Email</label>
          <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required autocomplete="email" readonly style="background: #f8fafc; color: #64748b;">
        </div>

        <div class="field">
          <label for="password">New password</label>
          <div class="input-wrap">
            <input id="password" name="password" type="password" autocomplete="new-password" minlength="6" required autofocus>
            <button type="button" class="input-action" id="togglePasswordBtn">Show</button>
          </div>
          <span class="field-hint">At least 6 characters.</span>
        </div>

        <div class="field">
          <label for="password_confirmation">Confirm new password</label>
          <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="6" required>
        </div>

        <button type="submit" class="btn btn-primary btn-block btn-lg" style="margin-top: 10px;">Reset password</button>
      </form>
    </div>
  </main>
@endsection

@push('scripts')
  <script>
    const toggleBtn = document.getElementById('togglePasswordBtn');
    const pwdInput = document.getElementById('password');
    if (toggleBtn && pwdInput) {
      toggleBtn.addEventListener('click', () => {
        const isPwd = pwdInput.type === 'password';
        pwdInput.type = isPwd ? 'text' : 'password';
        toggleBtn.textContent = isPwd ? 'Hide' : 'Show';
      });
    }
  </script>
@endpush
