<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>@yield('title', 'Admin Backoffice — NootaResume')</title>
  <link rel="icon" type="image/svg+xml" href="{{ asset('images/logos/nootaresume-mark-dark.svg') }}">
  <link rel="icon" href="{{ asset('images/logos/favicon.ico') }}" sizes="any">
  <link rel="stylesheet" href="{{ asset('css/style.css') }}">
  <style>
    *, *::before, *::after {
      box-sizing: border-box;
    }
    :root {
      --admin-sidebar-bg: #0f172a;
      --admin-sidebar-hover: #1e293b;
      --admin-sidebar-active: #334155;
      --admin-text: #f8fafc;
      --admin-muted: #94a3b8;
      --admin-bg: #f8fafc;
    }
    body {
      background: var(--admin-bg);
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
      margin: 0;
      color: #1e293b;
    }
    .admin-wrapper {
      display: flex;
      min-height: 100vh;
      width: 100%;
    }
    .admin-sidebar {
      width: 250px;
      background: var(--admin-sidebar-bg);
      color: var(--admin-text);
      display: flex;
      flex-direction: column;
      flex-shrink: 0;
    }
    .admin-brand {
      padding: 24px 20px;
      font-size: 18px;
      font-weight: 700;
      letter-spacing: -0.02em;
      border-bottom: 1px solid rgba(255,255,255,0.08);
      display: flex;
      align-items: center;
      gap: 10px;
    }
    .admin-brand span.badge-admin {
      background: #334155;
      color: #fff;
      font-size: 11px;
      padding: 2px 7px;
      border-radius: 999px;
      font-weight: 600;
      text-transform: uppercase;
    }
    .admin-nav {
      padding: 16px 12px;
      flex: 1;
      display: flex;
      flex-direction: column;
      gap: 4px;
    }
    .admin-nav a {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 10px 14px;
      color: var(--admin-muted);
      text-decoration: none;
      font-size: 14px;
      font-weight: 500;
      border-radius: 8px;
      transition: all 0.15s ease;
    }
    .admin-nav a:hover {
      background: var(--admin-sidebar-hover);
      color: #ffffff;
    }
    .admin-nav a.is-active {
      background: var(--admin-sidebar-active);
      color: #ffffff;
      font-weight: 600;
    }
    .admin-content {
      flex: 1;
      display: flex;
      flex-direction: column;
      overflow-x: hidden;
      min-width: 0;
      width: 100%;
    }
    .admin-topbar {
      background: #ffffff;
      border-bottom: 1px solid #e2e8f0;
      padding: 14px 32px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      width: 100%;
      box-sizing: border-box;
    }
    .admin-main {
      padding: 32px;
      flex: 1;
      width: 100%;
      box-sizing: border-box;
      min-height: 80vh;
    }
    .stat-cards {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
      gap: 20px;
      margin-bottom: 28px;
      width: 100%;
    }
    .stat-card {
      background: #ffffff;
      border: 1px solid #e2e8f0;
      border-radius: 12px;
      padding: 20px;
      box-shadow: 0 1px 3px rgba(0,0,0,0.03);
    }
    .stat-card-title {
      font-size: 13px;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.05em;
      color: #64748b;
      margin-bottom: 8px;
    }
    .stat-card-value {
      font-size: 28px;
      font-weight: 700;
      color: #0f172a;
    }
    .admin-card {
      background: #ffffff;
      border: 1px solid #e2e8f0;
      border-radius: 12px;
      box-shadow: 0 1px 3px rgba(0,0,0,0.03);
      overflow: hidden;
      width: 100%;
      box-sizing: border-box;
    }
    .admin-card-head {
      padding: 20px 24px;
      border-bottom: 1px solid #e2e8f0;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    .admin-card-head h2 {
      margin: 0;
      font-size: 17px;
      font-weight: 600;
    }
    .admin-table {
      width: 100%;
      border-collapse: collapse;
      text-align: left;
      font-size: 14px;
    }
    .admin-table th {
      background: #f8fafc;
      padding: 12px 20px;
      color: #64748b;
      font-weight: 600;
      font-size: 12px;
      text-transform: uppercase;
      letter-spacing: 0.04em;
      border-bottom: 1px solid #e2e8f0;
    }
    .admin-table td {
      padding: 14px 20px;
      border-bottom: 1px solid #f1f5f9;
      vertical-align: middle;
    }
    .admin-table tr:hover td {
      background: #f8fafc;
    }
    .badge-pill {
      display: inline-block;
      padding: 3px 8px;
      border-radius: 999px;
      font-size: 11px;
      font-weight: 600;
    }
    .badge-pro { background: #fef3c7; color: #92400e; }
    .badge-admin-role { background: #dbeafe; color: #1e40af; }
    .badge-standard { background: #f1f5f9; color: #475569; }
    .admin-table-responsive {
      width: 100%;
      overflow-x: auto;
      -webkit-overflow-scrolling: touch;
    }
    @media (max-width: 900px) {
      .admin-wrapper {
        flex-direction: column;
      }
      .admin-sidebar {
        width: 100%;
      }
      .admin-topbar {
        padding: 12px 18px;
        flex-wrap: wrap;
        gap: 10px;
      }
      .admin-main {
        padding: 18px 14px;
      }
    }
  </style>
  @stack('styles')
</head>
<body>
  <div class="admin-wrapper">
    <aside class="admin-sidebar">
      <div class="admin-brand">
        <a href="{{ route('home') }}" style="display: inline-flex; align-items: center; color: inherit; text-decoration: none;">
          <img src="{{ asset('images/logos/nootaresume-logo-dark.svg') }}" alt="NootaResume" style="height: 28px; width: auto; display: block;">
        </a>
        <span class="badge-admin">Admin</span>
      </div>
      <nav class="admin-nav">
        <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}">
          <x-icon name="home-simple" size="16" />
          Dashboard
        </a>
        <a href="{{ route('admin.users.index') }}" class="{{ request()->routeIs('admin.users.*') ? 'is-active' : '' }}">
          <x-icon name="user" size="16" />
          Users
        </a>
        <a href="{{ route('admin.resumes.index') }}" class="{{ request()->routeIs('admin.resumes.*') ? 'is-active' : '' }}">
          <x-icon name="page" size="16" />
          Generated CVs
        </a>
        <a href="{{ route('admin.blog.index') }}" class="{{ request()->routeIs('admin.blog.*') ? 'is-active' : '' }}">
          <x-icon name="journal-page" size="16" />
          Blog Posts
        </a>
        <a href="{{ route('admin.contacts.index') }}" class="{{ request()->routeIs('admin.contacts.*') ? 'is-active' : '' }}">
          <x-icon name="mail" size="16" />
          Inquiries
        </a>
        <a href="{{ route('admin.reviews.index') }}" class="{{ request()->routeIs('admin.reviews.*') ? 'is-active' : '' }}">
          <x-icon name="star" size="16" />
          Reviews
        </a>
        <a href="{{ route('admin.subscribers.index') }}" class="{{ request()->routeIs('admin.subscribers.*') ? 'is-active' : '' }}">
          <x-icon name="send-mail" size="16" />
          Subscribers
        </a>
        <a href="{{ route('admin.import.index') }}" class="{{ request()->routeIs('admin.import.*') ? 'is-active' : '' }}">
          <x-icon name="database-export" size="16" />
          Legacy DB Import
        </a>
        <a href="{{ route('templates.index') }}" target="_blank">
          <x-icon name="layout-left" size="16" />
          Templates (View)
        </a>

        <div style="margin-top: auto; padding-top: 16px; border-top: 1px solid rgba(255,255,255,0.08);">
          <a href="{{ route('resumes.index') }}">
            <x-icon name="arrow-left" size="16" />
            Exit to App
          </a>
        </div>
      </nav>
    </aside>

    <div class="admin-content">
      <header class="admin-topbar">
        <div>
          <strong style="font-size: 15px;">{{ auth()->user()->name }}</strong>
          <span style="color: #64748b; font-size: 13px; margin-left: 6px;">({{ auth()->user()->email }})</span>
        </div>
        <div style="display: flex; gap: 12px; align-items: center;">
          <a href="{{ route('home') }}" class="btn btn-ghost btn-sm" target="_blank">View Site</a>
          <form action="{{ route('logout') }}" method="POST" style="margin: 0;">
            @csrf
            <button type="submit" class="btn btn-secondary btn-sm">Log out</button>
          </form>
        </div>
      </header>

      @if(session('success'))
        <div style="padding: 16px 32px 0;">
          <div style="background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; padding: 12px 18px; border-radius: 8px; font-size: 14px;">
            {{ session('success') }}
          </div>
        </div>
      @endif

      @if(session('error'))
        <div style="padding: 16px 32px 0;">
          <div style="background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px 18px; border-radius: 8px; font-size: 14px;">
            {{ session('error') }}
          </div>
        </div>
      @endif

      <main class="admin-main">
        @yield('content')
      </main>
    </div>
  </div>
  <script src="{{ asset('js/h-loader.js') }}"></script>
  @stack('scripts')
</body>
</html>
