<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <link rel="icon" type="image/svg+xml" href="{{ asset('images/logos/favicon.svg') }}">
  <link rel="icon" href="{{ asset('images/logos/favicon.ico') }}" sizes="any">
  <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/logos/favicon-32x32.png') }}">
  <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('images/logos/favicon-16x16.png') }}">
  <link rel="apple-touch-icon" href="{{ asset('images/logos/apple-touch-icon.png') }}">
  <link rel="manifest" href="{{ asset('site.webmanifest') }}">
  <meta name="theme-color" content="#ffffff">
  @php
    $robotsDirective = trim((string) View::yieldContent('robots', 'index, follow'));
    $isNoindex = str_contains(strtolower($robotsDirective), 'noindex');
    $configuredBase = rtrim((string) config('app.url'), '/');
    $baseHost = parse_url($configuredBase, PHP_URL_HOST);
    $canonicalBase = ($configuredBase && $baseHost && ! in_array($baseHost, ['localhost', '127.0.0.1'], true))
        ? $configuredBase
        : rtrim(request()->getSchemeAndHttpHost(), '/');
    $rawPath = request()->getPathInfo();
    $normalizedPath = $rawPath === '/' ? '' : rtrim($rawPath, '/');
    $defaultCanonical = $canonicalBase . $normalizedPath . ($normalizedPath === '' ? '/' : '');
    if (request()->integer('page') > 1) {
        $defaultCanonical .= '?page=' . request()->integer('page');
    }
    $canonicalUrl = trim((string) View::yieldContent('canonical', $defaultCanonical));
  @endphp
  <title>@yield('title', 'NootaResume — Free Professional Resume Builder')</title>
  <meta name="description" content="@yield('meta_description', 'Build an ATS-friendly resume in minutes. Pick from 35+ polished templates, customize with live preview, and download as vector PDF.')">
  <meta name="robots" content="{{ $robotsDirective }}">
  @if(! $isNoindex)
    <link rel="canonical" href="{{ $canonicalUrl }}">
  @endif

  <!-- Open Graph & Twitter Card -->
  <meta property="og:site_name" content="NootaResume">
  <meta property="og:type" content="@yield('og_type', 'website')">
  <meta property="og:title" content="@yield('og_title', View::yieldContent('title', 'NootaResume — Free Professional Resume Builder'))">
  <meta property="og:description" content="@yield('og_description', View::yieldContent('meta_description', 'Build an ATS-friendly resume in minutes. Pick from 35+ polished templates, customize with live preview, and download as vector PDF.'))">
  <meta property="og:url" content="{{ $canonicalUrl }}">
  <meta property="og:image" content="@yield('og_image', asset('images/logos/apple-touch-icon.png'))">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="@yield('og_title', View::yieldContent('title', 'NootaResume — Free Professional Resume Builder'))">
  <meta name="twitter:description" content="@yield('og_description', View::yieldContent('meta_description', 'Build an ATS-friendly resume in minutes. Pick from 35+ polished templates, customize with live preview, and download as vector PDF.'))">
  <meta name="twitter:image" content="@yield('og_image', asset('images/logos/apple-touch-icon.png'))">
  
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  
  <link rel="stylesheet" href="{{ asset('css/style.css') }}">
  <link rel="stylesheet" href="{{ asset('css/resume.css?v=atelier') }}">

  <!-- Dodo Payments Checkout SDK CDN -->
  <script src="https://cdn.jsdelivr.net/npm/dodopayments-checkout@latest/dist/index.js" defer></script>

  @stack('styles')
  @stack('head')
</head>
<body data-page="@yield('page_name', 'home')">

  <!-- NootaResume Brand Page Preloader -->
  <div id="hPreloader" class="h-loader-overlay" style="position: fixed; inset: 0; z-index: 99999; transition: opacity 0.35s ease, visibility 0.35s ease;">
    <div class="h-loader">
      <div class="h-loader-icon">
        <img src="{{ asset('images/logos/nootaresume-loader.svg') }}" alt="NootaResume" class="h-loader-img">
      </div>
      <div class="h-loader-text" style="font-size: 13.5px; font-weight: 600; color: #475569; letter-spacing: -0.01em;">Loading NootaResume...</div>
    </div>
  </div>

  @if(auth()->check() && request()->routeIs(['resumes.index', 'dashboard', 'account.index', 'cover-letters.index']))
    <!-- App Header for authenticated dashboard/account pages -->
    <header class="app-header" id="appHeader">
      <div class="container app-header-inner">
        <a href="{{ route('home') }}" class="logo">
          <img src="{{ asset('images/logos/nootaresume-logo-light.svg') }}" alt="NootaResume">
        </a>
        <nav class="app-nav" aria-label="Dashboard navigation">
          <a href="{{ route('resumes.index') }}" class="{{ request()->routeIs('resumes.index') ? 'is-active' : '' }}">Resumes</a>
          <a href="{{ route('cover-letters.index') }}" class="{{ request()->routeIs('cover-letters.*') ? 'is-active' : '' }}">Cover Letters</a>
          <a href="{{ route('templates.index') }}" class="{{ request()->routeIs('templates.index') ? 'is-active' : '' }}">Templates</a>
          <a href="{{ route('blog.index') }}" class="{{ request()->routeIs('blog.*') ? 'is-active' : '' }}">Blog</a>
        </nav>
        <div class="app-header-actions">
          <div class="user-menu" id="userMenu">
            <button type="button" class="user-menu-button {{ request()->routeIs('account.*') ? 'is-active' : '' }}" id="userMenuButton" aria-haspopup="menu" aria-expanded="false">
              <span class="avatar">{{ strtoupper(substr(auth()->user()->name, 0, 2)) }}</span>
              <span class="user-menu-name">{{ auth()->user()->name }}</span>
            </button>
            <div class="user-menu-list" id="userMenuList" role="menu" hidden>
              <div class="user-menu-head">
                <strong>{{ auth()->user()->name }}</strong>
                <span>{{ auth()->user()->email }}</span>
              </div>
              @if(auth()->user()->isAdmin())
                <a href="{{ route('admin.dashboard') }}" role="menuitem" style="display: flex; align-items: center; gap: 8px;">
                  <x-icon name="shield-check" size="16" />
                  <span>Admin</span>
                </a>
              @endif
              <a href="{{ route('account.index') }}" role="menuitem" class="{{ request()->routeIs('account.*') ? 'is-active' : '' }}" style="display: flex; align-items: center; gap: 8px;">
                <img src="{{ asset('images/icons/icon-account.svg') }}" alt="" width="16" height="16" aria-hidden="true">
                <span>Account</span>
              </a>
              <form action="{{ route('logout') }}" method="POST" style="margin: 0;">
                @csrf
                <button type="submit" role="menuitem" data-action="logout" style="width: 100%; text-align: left; background: none; border: none; cursor: pointer; display: flex; align-items: center; gap: 8px;">
                  <img src="{{ asset('images/icons/icon-logout.svg') }}" alt="" width="16" height="16" aria-hidden="true">
                  <span>Log out</span>
                </button>
              </form>
            </div>
          </div>
          <button type="button" class="nav-toggle app-nav-toggle" id="appNavToggle" aria-expanded="false" aria-controls="appMobileMenu" aria-label="Open navigation menu">
            <span></span><span></span><span></span>
          </button>
        </div>
      </div>

      <div class="app-mobile-menu" id="appMobileMenu" aria-hidden="true">
        <div class="container">
          <nav class="app-mobile-nav" aria-label="Mobile dashboard navigation">
            <a href="{{ route('resumes.index') }}" class="{{ request()->routeIs('resumes.index') ? 'is-active' : '' }}">Resumes</a>
            <a href="{{ route('cover-letters.index') }}" class="{{ request()->routeIs('cover-letters.*') ? 'is-active' : '' }}">Cover Letters</a>
            <a href="{{ route('templates.index') }}" class="{{ request()->routeIs('templates.index') ? 'is-active' : '' }}">Templates</a>
            <a href="{{ route('blog.index') }}" class="{{ request()->routeIs('blog.*') ? 'is-active' : '' }}">Blog</a>
            <a href="{{ route('account.index') }}" class="{{ request()->routeIs('account.*') ? 'is-active' : '' }}">Account Settings</a>
            @if(auth()->user()->isAdmin())
              <a href="{{ route('admin.dashboard') }}">Admin Backoffice</a>
            @endif
          </nav>
          <div class="app-mobile-actions">
            <form action="{{ route('logout') }}" method="POST" style="margin: 0;">
              @csrf
              <button type="submit" class="btn btn-secondary btn-lg btn-block">Log out</button>
            </form>
          </div>
        </div>
      </div>
      <div class="app-menu-backdrop" id="appMenuBackdrop"></div>
    </header>
  @else
    <!-- Public Site Header -->
    <header class="site-header" id="siteHeader">
      <div class="container site-header-inner">
        <a href="{{ route('home') }}" class="logo">
          <img src="{{ asset('images/logos/nootaresume-logo-light.svg') }}" alt="NootaResume">
        </a>
        <nav class="site-nav" aria-label="Main">
          <a href="{{ route('home') }}#how" class="{{ request()->is('/') ? 'is-active' : '' }}">How it works</a>
          <a href="{{ route('templates.index') }}" class="{{ request()->routeIs('templates.index') ? 'is-active' : '' }}">Templates</a>
          <a href="{{ auth()->check() ? route('cover-letters.index') : route('cover-letters.guest') }}" class="{{ request()->routeIs('cover-letters.*') ? 'is-active' : '' }}">Cover Letters</a>
          <a href="{{ route('pricing') }}" class="{{ request()->routeIs('pricing') ? 'is-active' : '' }}">Pricing</a>
          <a href="{{ route('blog.index') }}" class="{{ request()->routeIs('blog.*') ? 'is-active' : '' }}">Blog</a>
        </nav>
        <div class="site-actions">
          @auth
            @if(auth()->user()->isAdmin())
              <a href="{{ route('admin.dashboard') }}" class="btn btn-ghost" style="color: var(--text); font-weight: 600;">Admin</a>
            @endif
            <a href="{{ route('resumes.index') }}" class="btn btn-brand">Dashboard</a>
          @else
            <a href="{{ route('login') }}" class="btn btn-ghost site-login">Log in</a>
            <a href="{{ route('register') }}" class="btn btn-brand">Get started</a>
          @endauth
        </div>
        <button type="button" class="nav-toggle" id="navToggle" aria-expanded="false" aria-controls="siteMenu" aria-label="Open menu">
          <span></span><span></span><span></span>
        </button>
      </div>
      <div class="site-menu" id="siteMenu">
        <div class="container">
          <nav class="site-menu-nav" aria-label="Main">
            <a href="{{ route('home') }}#how">How it works</a>
            <a href="{{ route('templates.index') }}">Templates</a>
            <a href="{{ auth()->check() ? route('cover-letters.index') : route('cover-letters.guest') }}">Cover Letters</a>
            <a href="{{ route('pricing') }}">Pricing</a>
            <a href="{{ route('about') }}">About</a>
            <a href="{{ route('blog.index') }}">Blog</a>
            <a href="{{ route('contact.show') }}">Contact</a>
          </nav>
          <div class="site-menu-actions">
            @auth
              <a href="{{ route('resumes.index') }}" class="btn btn-brand btn-lg btn-block">Dashboard</a>
            @else
              <a href="{{ route('register') }}" class="btn btn-brand btn-lg btn-block">Get started — it’s free</a>
              <a href="{{ route('login') }}" class="btn btn-secondary btn-lg btn-block">Log in</a>
            @endauth
          </div>
        </div>
      </div>
      <div class="site-menu-backdrop" id="menuBackdrop" data-menu-close></div>
    </header>
  @endif

  @if(session('success'))
    <div class="container" style="margin-top: 18px;">
      <div class="alert alert-success" style="background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; padding: 12px 16px; border-radius: 8px; font-size: 14px;">
        {{ session('success') }}
      </div>
    </div>
  @endif

  @if(session('error') || $errors->any())
    <div class="container" style="margin-top: 18px;">
      <div class="alert alert-danger" style="background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px 16px; border-radius: 8px; font-size: 14px;">
        {{ session('error') ?? $errors->first() }}
      </div>
    </div>
  @endif

  @yield('content')

  <footer class="site-footer">
    <div class="container">
      <div class="footer-grid">
        <div class="footer-brand">
          <a href="{{ route('home') }}" class="logo"><img src="{{ asset('images/logos/nootaresume-logo-dark.svg') }}" alt="NootaResume"></a>
          <p>Create a professional resume in minutes and download it as a PDF.</p>
          <form action="{{ route('newsletter.subscribe') }}" method="POST" style="margin-top: 16px; display: flex; gap: 8px; flex-wrap: wrap;">
            @csrf
            <input type="email" name="email" placeholder="Get career advice & updates..." required style="padding: 8px 14px; border: 1px solid #334155; border-radius: 6px; font-size: 13px; background: #1e293b; color: #f8fafc; flex: 1; min-width: 180px;">
            <button type="submit" class="btn btn-primary btn-sm" style="background: #334155; color: #fff;">Subscribe</button>
          </form>
        </div>
        <div class="footer-col">
          <h3>Product</h3>
          <ul>
            <li><a href="{{ route('home') }}#how">How it works</a></li>
            <li><a href="{{ route('templates.index') }}">Templates</a></li>
            <li><a href="{{ auth()->check() ? route('cover-letters.index') : route('cover-letters.guest') }}">Cover Letters</a></li>
            <li><a href="{{ route('pricing') }}">Pricing</a></li>
            <li><a href="{{ auth()->check() ? route('resumes.index') : route('register') }}">Create a resume</a></li>
          </ul>
        </div>
        <div class="footer-col">
          <h3>Company</h3>
          <ul>
            <li><a href="{{ route('about') }}">About us</a></li>
            <li><a href="{{ route('blog.index') }}">Blog</a></li>
            <li><a href="{{ route('home') }}#faq">FAQ</a></li>
            <li><a href="{{ route('contact.show') }}">Contact</a></li>
          </ul>
        </div>
        <div class="footer-col">
          <h3>Legal</h3>
          <ul>
            <li><a href="{{ route('privacy') }}">Privacy policy</a></li>
            <li><a href="{{ route('terms') }}">Terms of service</a></li>
          </ul>
        </div>
      </div>
      <div class="footer-bottom">© {{ date('Y') }} NootaResume. Built with Laravel 12.</div>
    </div>
  </footer>

  <script src="{{ asset('js/h-loader.js') }}"></script>
  <script src="{{ asset('js/store.js') }}"></script>
  <script src="{{ asset('js/render.js?v=atelier') }}"></script>
  <script src="{{ asset('js/motion.js') }}"></script>
  <script>
    // Header scroll & mobile toggle
    const siteHeader = document.getElementById('siteHeader');
    if (siteHeader) {
      const onScroll = () => siteHeader.classList.toggle('is-scrolled', window.scrollY > 8);
      window.addEventListener('scroll', onScroll, { passive: true });
      onScroll();
      
      const toggle = document.getElementById('navToggle');
      const menu = document.getElementById('siteMenu');
      const backdrop = document.getElementById('menuBackdrop');
      if (toggle && menu) {
        toggle.addEventListener('click', () => {
          const open = menu.classList.toggle('is-open');
          toggle.classList.toggle('is-active', open);
          toggle.setAttribute('aria-expanded', String(open));
          document.body.classList.toggle('menu-open', open);
        });
        if (backdrop) {
          backdrop.addEventListener('click', () => {
            menu.classList.remove('is-open');
            toggle.classList.remove('is-active');
            toggle.setAttribute('aria-expanded', 'false');
            document.body.classList.remove('menu-open');
          });
        }
      }
    }

    // Authenticated app header responsive drawer
    const appHeader = document.getElementById('appHeader');
    const appNavToggle = document.getElementById('appNavToggle');
    const appMobileMenu = document.getElementById('appMobileMenu');
    const appMenuBackdrop = document.getElementById('appMenuBackdrop');
    if (appHeader && appNavToggle && appMobileMenu) {
      const setAppMenuOpen = (open) => {
        appHeader.classList.toggle('is-menu-open', open);
        appNavToggle.setAttribute('aria-expanded', String(open));
        appMobileMenu.setAttribute('aria-hidden', String(!open));
        document.documentElement.classList.toggle('menu-lock', open);
      };

      appNavToggle.addEventListener('click', (e) => {
        e.stopPropagation();
        const isOpen = appHeader.classList.contains('is-menu-open');
        setAppMenuOpen(!isOpen);
      });

      if (appMenuBackdrop) {
        appMenuBackdrop.addEventListener('click', () => setAppMenuOpen(false));
      }

      document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && appHeader.classList.contains('is-menu-open')) {
          setAppMenuOpen(false);
        }
      });

      appMobileMenu.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => setAppMenuOpen(false));
      });
    }

    // User menu toggle
    const userMenuButton = document.getElementById('userMenuButton');
    const userMenuList = document.getElementById('userMenuList');
    if (userMenuButton && userMenuList) {
      userMenuButton.addEventListener('click', (e) => {
        e.stopPropagation();
        const isOpen = !userMenuList.hasAttribute('hidden');
        if (isOpen) {
          userMenuList.setAttribute('hidden', '');
        } else {
          userMenuList.removeAttribute('hidden');
        }
      });
      document.addEventListener('click', () => {
        if (userMenuList) userMenuList.setAttribute('hidden', '');
      });
    }

    // Lock background scroll when any dialog/modal is open
    const syncDialogScroll = () => {
      const openDialog = document.querySelector('dialog[open]');
      if (openDialog) {
        document.documentElement.style.overflow = 'hidden';
        document.body.style.overflow = 'hidden';
      } else {
        document.documentElement.style.overflow = '';
        document.body.style.overflow = '';
      }
    };

    const dialogObserver = new MutationObserver(() => syncDialogScroll());
    dialogObserver.observe(document.body, { attributes: true, subtree: true, attributeFilter: ['open'] });
    document.querySelectorAll('dialog').forEach(d => {
      d.addEventListener('close', syncDialogScroll);
      d.addEventListener('cancel', syncDialogScroll);
    });
  </script>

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
