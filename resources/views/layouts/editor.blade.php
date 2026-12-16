<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <link rel="icon" type="image/svg+xml" href="{{ asset('images/logos/nootaresume-mark-light.svg') }}">
  <link rel="icon" href="{{ asset('images/logos/favicon.ico') }}" sizes="any">
  <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/logos/favicon-32x32.png') }}">
  <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('images/logos/favicon-16x16.png') }}">
  <link rel="apple-touch-icon" href="{{ asset('images/logos/apple-touch-icon.png') }}">
  <link rel="manifest" href="{{ asset('site.webmanifest') }}">
  <meta name="theme-color" content="#ffffff">
  <meta name="robots" content="noindex, nofollow">
  <title>@yield('title', 'Editor — NootaResume')</title>
  
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  
  <link rel="stylesheet" href="{{ asset('css/style.css') }}">
  <link rel="stylesheet" href="{{ asset('css/resume.css?v=atelier') }}">

  <!-- Dodo Payments Checkout SDK CDN -->
  <script src="https://cdn.jsdelivr.net/npm/dodopayments-checkout@latest/dist/index.js"></script>
</head>
<body class="editor-body">
  <!-- NootaResume Brand Editor Preloader -->
  <div id="hPreloader" class="h-loader-overlay is-active" style="position: fixed; inset: 0; z-index: 99999; transition: opacity 0.35s ease, visibility 0.35s ease;">
    <div class="h-loader">
      <div class="h-loader-icon">
        <img src="{{ asset('images/logos/nootaresume-loader.svg') }}" alt="NootaResume" class="h-loader-img">
      </div>
      <div class="h-loader-text" style="font-size: 13.5px; font-weight: 600; color: #475569; letter-spacing: -0.01em;">Loading Editor...</div>
    </div>
  </div>

  @yield('content')

  <script src="{{ asset('js/h-loader.js') }}"></script>
  <script src="{{ asset('js/store.js') }}"></script>
  <script src="{{ asset('js/render.js?v=atelier') }}"></script>

  <!-- Global Dodo Payments Checkout Driver -->
  <script>
    document.addEventListener("DOMContentLoaded", function () {
      const sdk = window.DodoPaymentsCheckout || window.DodoPayments;
      if (sdk && typeof sdk.Initialize === 'function') {
        sdk.Initialize({
          mode: "{{ config('services.dodo.environment', 'test_mode') === 'live_mode' ? 'live' : 'test' }}",
          displayType: "overlay",
          onEvent: function (event) {
            if (event && event.event_type === 'checkout.redirect') {
              window.location.href = "{{ route('resumes.index', ['payment' => 'success']) }}";
            }
          }
        });
      }
    });

    async function openDodoCheckout(planOrProductId, templateSlug = '') {
      @auth
        const isProductId = typeof planOrProductId === 'string' && planOrProductId.startsWith('pdt_');
        const payload = {
          plan: isProductId ? '' : (planOrProductId || 'sprint'),
          product_id: isProductId ? planOrProductId : '',
          template_slug: templateSlug || window.__currentPaywallTemplate || ''
        };

        try {
          const res = await fetch("{{ route('checkout.session') }}", {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
              'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
            },
            body: JSON.stringify(payload)
          });

          const data = await res.json();
          if (data.fallback_url) {
            window.location.href = data.fallback_url;
            return;
          }
          if (!res.ok || !data.checkout_url) {
            alert(data.error || 'Could not start Dodo Payments checkout. Please try again.');
            return;
          }

          const sdk = window.DodoPaymentsCheckout || window.DodoPayments;
          if (sdk && sdk.Checkout && typeof sdk.Checkout.open === 'function') {
            sdk.Checkout.open({ checkoutUrl: data.checkout_url });
          } else {
            window.location.href = data.checkout_url;
          }
        } catch (err) {
          console.error('Dodo checkout error:', err);
          alert('Unable to connect to checkout. Please try again.');
        }
      @else
        window.location.href = "{{ route('login') }}?redirect=" + encodeURIComponent(window.location.href);
      @endauth
    }
  </script>

  @stack('scripts')
</body>
</html>
