@extends('layouts.app')

@section('title', 'Pricing Plans — NootaResume')
@section('page_name', 'pricing')

@section('content')
<style>
  .pricing-page {
    position: relative;
    overflow-x: hidden;
    background: var(--bg);
    color: var(--text);
  }

  .pricing-hero {
    position: relative;
    padding: 68px 0 44px;
    text-align: center;
    background:
      radial-gradient(60% 50% at 50% 0%, rgba(24, 24, 27, 0.06), transparent 70%),
      var(--bg);
  }

  .pricing-hero-grid {
    position: absolute;
    inset: 0;
    pointer-events: none;
    background-image:
      linear-gradient(to right, rgba(24, 24, 27, 0.035) 1px, transparent 1px),
      linear-gradient(to bottom, rgba(24, 24, 27, 0.035) 1px, transparent 1px);
    background-size: 48px 48px;
    mask-image: linear-gradient(to bottom, rgba(0, 0, 0, 0.7), transparent 85%);
    -webkit-mask-image: linear-gradient(to bottom, rgba(0, 0, 0, 0.7), transparent 85%);
  }

  .pricing-hero .container {
    position: relative;
    z-index: 1;
  }

  .pricing-hero .eyebrow {
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: var(--text-soft);
    margin: 0 auto 18px;
  }

  .pricing-hero h1 {
    font-size: clamp(2.1rem, 4.2vw, 3.15rem);
    font-weight: 800;
    letter-spacing: -0.035em;
    color: var(--text);
    margin: 0 auto 16px;
    max-width: 740px;
    line-height: 1.12;
  }

  .pricing-hero .subtitle {
    font-size: 1.06rem;
    color: var(--muted);
    max-width: 620px;
    margin: 0 auto 26px;
    line-height: 1.65;
  }

  .no-sub-pill {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: var(--surface);
    border: 1px solid var(--border);
    color: var(--text-soft);
    padding: 8px 18px;
    border-radius: 999px;
    font-size: 0.85rem;
    font-weight: 600;
    box-shadow: var(--shadow-sm);
    margin-bottom: 48px;
  }
  .no-sub-pill svg {
    color: var(--success);
  }
  .no-sub-pill strong {
    color: var(--text);
  }

  /* Pricing Cards Grid */
  .pricing-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 20px;
    align-items: stretch;
    margin-bottom: 52px;
    text-align: left;
  }
  @media (max-width: 1120px) {
    .pricing-grid {
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 24px;
    }
  }
  @media (max-width: 640px) {
    .pricing-grid {
      grid-template-columns: 1fr;
      max-width: 460px;
      margin-left: auto;
      margin-right: auto;
    }
  }

  .price-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    padding: 30px 24px 26px;
    display: flex;
    flex-direction: column;
    position: relative;
    box-shadow: var(--shadow);
    transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
  }
  .price-card:hover {
    transform: translateY(-4px);
    border-color: var(--border-strong);
    box-shadow: var(--shadow-lg);
  }

  .price-card--featured {
    border: 2px solid var(--accent);
    background: linear-gradient(180deg, #ffffff 0%, var(--surface-muted) 100%);
    box-shadow: 0 24px 48px -16px rgba(24, 24, 27, 0.22);
  }
  .price-card--featured:hover {
    border-color: #000000;
  }

  .popular-badge {
    position: absolute;
    top: -13px;
    left: 50%;
    transform: translateX(-50%);
    background: linear-gradient(135deg, #18181b 0%, #3f3f46 100%);
    color: #ffffff;
    font-size: 0.72rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    padding: 5px 14px;
    border-radius: 999px;
    white-space: nowrap;
    box-shadow: 0 6px 16px rgba(24, 24, 27, 0.24);
  }

  .plan-tag {
    display: inline-block;
    align-self: flex-start;
    font-size: 0.72rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: var(--muted);
    background: var(--surface-muted);
    padding: 4px 10px;
    border-radius: 6px;
    margin-bottom: 12px;
  }
  .price-card--featured .plan-tag {
    background: var(--accent);
    color: #ffffff;
  }

  .price-card h2 {
    font-size: 1.25rem;
    font-weight: 700;
    color: var(--text);
    margin: 0 0 8px;
    letter-spacing: -0.02em;
  }

  .plan-desc {
    font-size: 0.875rem;
    color: var(--muted);
    line-height: 1.55;
    min-height: 44px;
    margin: 0 0 20px;
  }

  .price-row {
    display: flex;
    align-items: baseline;
    gap: 6px;
    margin-bottom: 6px;
  }
  .price-amount {
    font-size: 2.4rem;
    font-weight: 800;
    letter-spacing: -0.035em;
    color: var(--text);
    line-height: 1;
  }
  .price-period {
    font-size: 0.85rem;
    color: var(--muted);
    font-weight: 500;
  }
  .price-sub {
    font-size: 0.8rem;
    color: var(--success);
    font-weight: 600;
    min-height: 20px;
    margin-bottom: 22px;
  }
  .price-sub--muted {
    color: var(--muted);
    font-weight: 500;
  }

  .plan-cta {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    width: 100%;
    padding: 12px 16px;
    border-radius: var(--radius);
    font-size: 0.92rem;
    font-weight: 600;
    text-decoration: none;
    cursor: pointer;
    border: 1px solid transparent;
    transition: all 0.18s ease;
    margin-bottom: 24px;
    box-sizing: border-box;
  }
  .plan-cta--outline {
    background: var(--surface);
    border-color: var(--border-strong);
    color: var(--text);
  }
  .plan-cta--outline:hover {
    background: var(--surface-muted);
    border-color: var(--text);
  }
  .plan-cta--primary {
    background: linear-gradient(135deg, #18181b 0%, #3f3f46 100%);
    color: #ffffff;
    box-shadow: 0 6px 18px -4px rgba(24, 24, 27, 0.42);
  }
  .plan-cta--primary:hover {
    background: linear-gradient(135deg, #09090b 0%, #27272a 100%);
    box-shadow: 0 10px 24px -4px rgba(24, 24, 27, 0.52);
    transform: translateY(-1px);
  }
  .plan-cta--soft-dark {
    background: var(--surface-muted);
    border-color: var(--border-strong);
    color: var(--text);
  }
  .plan-cta--soft-dark:hover {
    background: var(--accent);
    border-color: var(--accent);
    color: #ffffff;
  }

  .plan-features {
    list-style: none;
    padding: 20px 0 0;
    margin: 0;
    display: flex;
    flex-direction: column;
    gap: 11px;
    font-size: 0.875rem;
    color: var(--text-soft);
    border-top: 1px solid var(--border);
    flex: 1;
  }
  .plan-features li {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    line-height: 1.45;
  }
  .plan-features code {
    font-size: 0.78rem;
    background: var(--surface-muted);
    border: 1px solid var(--border);
    padding: 1px 6px;
    border-radius: 5px;
    color: var(--text);
  }
  .check-icon {
    flex-shrink: 0;
    width: 19px;
    height: 19px;
    border-radius: 50%;
    background: #dcfce7;
    color: var(--success);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    margin-top: 2px;
  }
  .cross-icon {
    flex-shrink: 0;
    width: 19px;
    height: 19px;
    border-radius: 50%;
    background: var(--surface-muted);
    color: var(--muted);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    margin-top: 2px;
  }
  .feature-muted {
    color: var(--muted);
  }

  /* Trust Strip */
  .trust-strip {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 16px 36px;
    padding: 20px 28px;
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    box-shadow: var(--shadow-sm);
    margin-bottom: 76px;
    font-size: 0.88rem;
    color: var(--text-soft);
  }
  .trust-item {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    font-weight: 500;
  }
  .trust-item svg {
    color: var(--text);
  }

  /* Comparison Table */
  .comparison-section {
    margin-bottom: 84px;
  }
  .comparison-section h2 {
    text-align: center;
    font-size: clamp(1.6rem, 3vw, 2rem);
    font-weight: 800;
    color: var(--text);
    margin: 0 0 10px;
    letter-spacing: -0.025em;
  }
  .comparison-section > p {
    text-align: center;
    color: var(--muted);
    margin: 0 auto 32px;
    max-width: 560px;
  }
  .table-wrap {
    overflow-x: auto;
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    background: var(--surface);
    box-shadow: var(--shadow);
  }
  .compare-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 720px;
    text-align: left;
    font-size: 0.9rem;
  }
  .compare-table th,
  .compare-table td {
    padding: 15px 18px;
    border-bottom: 1px solid var(--border);
  }
  .compare-table thead th {
    background: var(--surface-muted);
    font-weight: 700;
    color: var(--text);
    font-size: 0.9rem;
  }
  .compare-table thead th.col-highlight {
    background: var(--accent);
    color: #ffffff;
  }
  .compare-table thead th:not(:first-child),
  .compare-table tbody td:not(:first-child) {
    text-align: center;
  }
  .compare-table tbody tr:last-child td {
    border-bottom: none;
  }
  .compare-table .cat-row td {
    background: var(--bg);
    font-weight: 700;
    font-size: 0.76rem;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: var(--muted);
    text-align: left !important;
    padding: 10px 18px;
  }
  .compare-table code {
    font-size: 0.78rem;
    background: var(--surface-muted);
    border: 1px solid var(--border);
    padding: 2px 6px;
    border-radius: 5px;
    color: var(--text);
  }
  .col-highlight {
    background: rgba(24, 24, 27, 0.025);
  }
  .pill-yes {
    color: var(--success);
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    justify-content: center;
  }
  .pill-no {
    color: var(--border-strong);
    display: inline-flex;
    align-items: center;
    justify-content: center;
  }

  /* FAQ */
  .pricing-faq {
    max-width: 780px;
    margin: 0 auto 76px;
  }
  .pricing-faq h2 {
    text-align: center;
    font-size: clamp(1.6rem, 3vw, 2rem);
    font-weight: 800;
    color: var(--text);
    margin: 0 0 28px;
    letter-spacing: -0.025em;
  }
  .faq-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
  }
  .faq-item {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    padding: 18px 22px;
    box-shadow: var(--shadow-sm);
    transition: border-color 0.15s ease;
  }
  .faq-item:hover {
    border-color: var(--border-strong);
  }
  .faq-item summary {
    font-weight: 600;
    color: var(--text);
    cursor: pointer;
    list-style: none;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    font-size: 0.98rem;
  }
  .faq-item summary::-webkit-details-marker {
    display: none;
  }
  .faq-item summary::after {
    content: "+";
    font-size: 1.25rem;
    font-weight: 500;
    color: var(--muted);
    transition: transform 0.2s ease, color 0.2s ease;
  }
  .faq-item[open] summary::after {
    content: "−";
    color: var(--text);
  }
  .faq-item p {
    margin: 12px 0 0;
    font-size: 0.92rem;
    color: var(--text-soft);
    line-height: 1.65;
  }
  .faq-item code {
    font-size: 0.82rem;
    background: var(--surface-muted);
    border: 1px solid var(--border);
    padding: 1px 6px;
    border-radius: 5px;
    color: var(--text);
  }

  /* Bottom Banner */
  .pricing-cta-banner {
    background: linear-gradient(135deg, #18181b 0%, #27272a 100%);
    color: #ffffff;
    border-radius: 20px;
    padding: 40px 32px;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 24px;
    margin-bottom: 84px;
    box-shadow: var(--shadow-lg);
  }
  .pricing-cta-banner h3 {
    font-size: 1.5rem;
    font-weight: 800;
    margin: 0 0 8px;
    color: #ffffff;
  }
  .pricing-cta-banner p {
    margin: 0;
    color: #d4d4d8;
    font-size: 0.95rem;
    max-width: 560px;
    line-height: 1.55;
  }
  .pricing-cta-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: #ffffff;
    color: var(--text);
    padding: 12px 22px;
    border-radius: var(--radius);
    font-weight: 700;
    font-size: 0.94rem;
    text-decoration: none;
    white-space: nowrap;
    transition: transform 0.15s ease, background 0.15s ease;
  }
  .pricing-cta-btn:hover {
    background: var(--surface-muted);
    transform: translateY(-1px);
  }
</style>

<main class="pricing-page">
  <section class="pricing-hero">
    <div class="pricing-hero-grid" aria-hidden="true"></div>
    <div class="container">
      <p class="eyebrow eyebrow--pill"><span class="pulse-dot"></span>Pricing Plans</p>
      <h1>Pay only <span class="text-gradient">when you're ready to apply</span></h1>
      <p class="subtitle">Zero recurring subscriptions. Build and preview your resume for free, then pick the pass that matches your job search—from a single template download to a full year of access.</p>

      <div class="no-sub-pill">
        <x-icon name="shield-check" size="16" />
        <span><strong>Zero Auto-Renewals</strong> &middot; One-time payments powered by Dodo Payments</span>
      </div>

      <div class="pricing-grid">
        <!-- Tier 1: Free Forever -->
        <article class="price-card">
          <span class="plan-tag">Starter</span>
          <h2>Free Forever</h2>
          <p class="plan-desc">Build, edit, and test your first ATS-ready resume with zero upfront cost.</p>
          <div class="price-row">
            <span class="price-amount">$0</span>
            <span class="price-period">/ forever</span>
          </div>
          <div class="price-sub price-sub--muted">No credit card required</div>

          @auth
            <a href="{{ route('resumes.create') }}" class="plan-cta plan-cta--outline">Start Building Free</a>
          @else
            <a href="{{ route('register') }}" class="plan-cta plan-cta--outline">Create Free Account</a>
          @endauth

          <ul class="plan-features">
            <li><span class="check-icon"><x-icon name="check" size="12" /></span><span><strong>1</strong> standard template (<code>classic-minimal</code>)</span></li>
            <li><span class="check-icon"><x-icon name="check" size="12" /></span><span><strong>1</strong> free ATS PDF download included</span></li>
            <li><span class="check-icon"><x-icon name="check" size="12" /></span><span><strong>3</strong> AI Bullet Enhancer credits</span></li>
            <li><span class="check-icon"><x-icon name="check" size="12" /></span><span>Live editor preview across all 35+ templates</span></li>
            <li><span class="check-icon"><x-icon name="check" size="12" /></span><span>JSON backup &amp; plain-text ATS export</span></li>
            <li class="feature-muted"><span class="cross-icon"><x-icon name="xmark" size="12" /></span><span>Full ATS Match Scanner &amp; Keyword Reveal</span></li>
          </ul>
        </article>

        <!-- Tier 2: Single Template Pass -->
        <article class="price-card">
          <span class="plan-tag">Pay Once</span>
          <h2>Single Template Pass</h2>
          <p class="plan-desc">Unlock your favorite design permanently for one fast, clean export.</p>
          <div class="price-row">
            <span class="price-amount">$2.99</span>
            <span class="price-period">one-time</span>
          </div>
          <div class="price-sub">Permanent unlock for 1 template</div>

          <button
            type="button"
            class="plan-cta plan-cta--outline"
            data-plan="single"
            data-product-id="{{ config('services.dodo.products.single') }}"
            onclick="openSingleTemplatePicker(this)"
          >
            Unlock 1 Template ($2.99)
          </button>

          <ul class="plan-features">
            <li><span class="check-icon"><x-icon name="check" size="12" /></span><span>Lifetime access to <strong>1 chosen template</strong></span></li>
            <li><span class="check-icon"><x-icon name="check" size="12" /></span><span><strong>Unlimited</strong> PDF downloads for that design</span></li>
            <li><span class="check-icon"><x-icon name="check" size="12" /></span><span>Custom accent colors, margins &amp; typography</span></li>
            <li><span class="check-icon"><x-icon name="check" size="12" /></span><span>100% upgrade credit toward Sprint or Annual Pass</span></li>
            <li><span class="check-icon"><x-icon name="check" size="12" /></span><span>Unbranded high-res vector PDF</span></li>
            <li class="feature-muted"><span class="cross-icon"><x-icon name="xmark" size="12" /></span><span>ATS Keyword Scanner &amp; 50 AI credits</span></li>
          </ul>
        </article>

        <!-- Tier 3: 14-Day Career Sprint (Featured) -->
        <article class="price-card price-card--featured">
          <span class="popular-badge">&starf; Most Popular</span>
          <span class="plan-tag">Job Search Mode</span>
          <h2>14-Day Career Sprint</h2>
          <p class="plan-desc">Everything you need for an intense two-week application push—with no renewal trap.</p>
          <div class="price-row">
            <span class="price-amount">$6.99</span>
            <span class="price-period">/ 14 days flat</span>
          </div>
          <div class="price-sub">Never auto-renews &middot; Includes 50 AI credits</div>

          <button
            type="button"
            class="plan-cta plan-cta--primary btn-shine"
            data-plan="sprint"
            data-product-id="{{ config('services.dodo.products.sprint') }}"
            onclick="startPlanCheckout(this)"
          >
            <span>Start 14-Day Sprint ($6.99)</span>
            <x-icon name="arrow-right" size="16" class="btn-arrow" />
          </button>

          <ul class="plan-features">
            <li><span class="check-icon"><x-icon name="check" size="12" /></span><span>All <strong>35+ premium templates</strong> unlocked</span></li>
            <li><span class="check-icon"><x-icon name="check" size="12" /></span><span><strong>Unlimited</strong> PDF exports &amp; tailored versions</span></li>
            <li><span class="check-icon"><x-icon name="check" size="12" /></span><span><strong>+50 AI Bullet Enhancer</strong> &amp; summary credits</span></li>
            <li><span class="check-icon"><x-icon name="check" size="12" /></span><span>Full <strong>ATS Match Scanner</strong> &amp; Keyword Reveal</span></li>
            <li><span class="check-icon"><x-icon name="check" size="12" /></span><span>Automatic expiry after 14 days (zero billing surprises)</span></li>
          </ul>
        </article>

        <!-- Tier 4: Annual Career Pass -->
        <article class="price-card">
          <span class="plan-tag">Best Long-Term Value</span>
          <h2>Annual Career Pass</h2>
          <p class="plan-desc">Unlock every template, future release, and ATS tool for a full year with one payment.</p>
          <div class="price-row">
            <span class="price-amount">$29</span>
            <span class="price-period">/ year (one-time)</span>
          </div>
          <div class="price-sub">Includes +150 AI credits &middot; Never auto-renews</div>

          <button
            type="button"
            class="plan-cta plan-cta--soft-dark"
            data-plan="annual"
            data-product-id="{{ config('services.dodo.products.annual') }}"
            onclick="startPlanCheckout(this)"
          >
            Get Annual Pass ($29)
          </button>

          <ul class="plan-features">
            <li><span class="check-icon"><x-icon name="check" size="12" /></span><span><strong>1 full year of access</strong> to all 35+ &amp; future templates</span></li>
            <li><span class="check-icon"><x-icon name="check" size="12" /></span><span><strong>Unlimited</strong> PDF exports for 12 months</span></li>
            <li><span class="check-icon"><x-icon name="check" size="12" /></span><span><strong>+150 AI Generation Credits</strong></span></li>
            <li><span class="check-icon"><x-icon name="check" size="12" /></span><span>Full <strong>ATS Match Scanner</strong> &amp; Keyword Reveal</span></li>
            <li><span class="check-icon"><x-icon name="check" size="12" /></span><span>Automatic expiry after 1 year (zero billing surprises)</span></li>
          </ul>
        </article>
      </div>

      <!-- Trust Strip -->
      <div class="trust-strip">
        <div class="trust-item">
          <x-icon name="shield-check" size="18" />
          <span>30-day money-back guarantee</span>
        </div>
        <div class="trust-item">
          <x-icon name="lock" size="18" />
          <span>256-bit SSL encrypted Dodo Payments checkout</span>
        </div>
        <div class="trust-item">
          <x-icon name="clock" size="18" />
          <span>Instant access, zero auto-renewals</span>
        </div>
      </div>

      <!-- Feature Comparison Table -->
      <section class="comparison-section">
        <h2>Compare plans side by side</h2>
        <p>Every tier lets you edit freely. Upgrade only for the export, AI, and ATS capabilities you need.</p>

        <div class="table-wrap">
          <table class="compare-table">
            <thead>
              <tr>
                <th>Feature</th>
                <th>Free Forever</th>
                <th>Single Template ($2.99)</th>
                <th class="col-highlight">14-Day Sprint ($6.99)</th>
                <th>Annual Pass ($29)</th>
              </tr>
            </thead>
            <tbody>
              <tr class="cat-row"><td colspan="5">Templates &amp; Downloads</td></tr>
              <tr>
                <td>Unlocked templates</td>
                <td>1 (<code>classic-minimal</code>)</td>
                <td>1 chosen template</td>
                <td class="col-highlight">All 35+ templates</td>
                <td>All 35+ &amp; future</td>
              </tr>
              <tr>
                <td>ATS-compliant vector PDF downloads</td>
                <td>1 free download</td>
                <td>Unlimited (for chosen)</td>
                <td class="col-highlight">Unlimited (14 days)</td>
                <td>Unlimited (1 year)</td>
              </tr>
              <tr>
                <td>JSON backup &amp; plain-text export</td>
                <td><span class="pill-yes" aria-label="Included"><x-icon name="check" size="15" /></span></td>
                <td><span class="pill-yes" aria-label="Included"><x-icon name="check" size="15" /></span></td>
                <td class="col-highlight"><span class="pill-yes" aria-label="Included"><x-icon name="check" size="15" /></span></td>
                <td><span class="pill-yes" aria-label="Included"><x-icon name="check" size="15" /></span></td>
              </tr>
              <tr>
                <td>Custom section labels &amp; accent colors</td>
                <td><span class="pill-yes" aria-label="Included"><x-icon name="check" size="15" /></span></td>
                <td><span class="pill-yes" aria-label="Included"><x-icon name="check" size="15" /></span></td>
                <td class="col-highlight"><span class="pill-yes" aria-label="Included"><x-icon name="check" size="15" /></span></td>
                <td><span class="pill-yes" aria-label="Included"><x-icon name="check" size="15" /></span></td>
              </tr>
              <tr class="cat-row"><td colspan="5">AI &amp; ATS Optimization</td></tr>
              <tr>
                <td>AI Bullet Enhancer credits</td>
                <td>3 starter credits</td>
                <td>3 starter credits</td>
                <td class="col-highlight">+50 credits</td>
                <td>+150 credits</td>
              </tr>
              <tr>
                <td>ATS Match Scanner &amp; Keyword Reveal</td>
                <td><span class="pill-no" aria-label="Not included"><x-icon name="xmark" size="15" /></span></td>
                <td><span class="pill-no" aria-label="Not included"><x-icon name="xmark" size="15" /></span></td>
                <td class="col-highlight"><span class="pill-yes" aria-label="Included"><x-icon name="check" size="15" /></span></td>
                <td><span class="pill-yes" aria-label="Included"><x-icon name="check" size="15" /></span></td>
              </tr>
              <tr class="cat-row"><td colspan="5">Billing &amp; Access</td></tr>
              <tr>
                <td>Billing type</td>
                <td>Free</td>
                <td>One-time</td>
                <td class="col-highlight">One-time (14 days)</td>
                <td>One-time (1 year)</td>
              </tr>
              <tr>
                <td>Auto-renewal</td>
                <td>None</td>
                <td>None</td>
                <td class="col-highlight"><strong>Never</strong></td>
                <td>None</td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <!-- FAQ -->
      <section class="pricing-faq">
        <h2>Frequently asked questions</h2>
        <div class="faq-list">
          <details class="faq-item" open>
            <summary>Does the 14-Day Career Sprint auto-renew?</summary>
            <p>Never. You pay $6.99 once for 14 full days of unlimited templates, unlimited PDF exports, the ATS Match Scanner, and +50 AI credits. When the 14 days end, you are never charged again—and you can always extend by another 14 days anytime you restart a job search.</p>
          </details>
          <details class="faq-item">
            <summary>What do I get on the Free Forever tier?</summary>
            <p>You can create an account, preview your resume in any of our 35+ templates, customize section labels, use 3 starter AI credits, export JSON backups, and download 1 clean ATS PDF using the <code>classic-minimal</code> template completely free.</p>
          </details>
          <details class="faq-item">
            <summary>How does the $2.99 Single Template Pass work?</summary>
            <p>Pick any premium template right from the template gallery or editor paywall and unlock it permanently for $2.99. You can edit and re-export PDFs with that template as many times as you want, forever—plus your $2.99 counts toward an upgrade if you later want all templates.</p>
          </details>
          <details class="faq-item">
            <summary>Are exported PDFs truly ATS-compatible?</summary>
            <p>Yes. Every PDF is generated server-side as a true vector document preserving selectable text layers, clean heading hierarchy, and standard UTF-8 reading order so systems like Greenhouse, Lever, Workday, and Taleo parse your resume accurately.</p>
          </details>
          <details class="faq-item">
            <summary>What if I'm not satisfied after upgrading?</summary>
            <p>Every paid pass (Single Template, 14-Day Sprint, and Annual Pass) is covered by a 30-day money-back guarantee. Reach out to support with your Dodo Payments receipt ID and we'll issue a full refund.</p>
          </details>
        </div>
      </section>

      <!-- Bottom CTA -->
      <section class="pricing-cta-banner">
        <div>
          <h3>Ready to build your standout resume?</h3>
          <p>Start editing with live preview for free—and only upgrade when you're ready to download.</p>
        </div>
        <a href="{{ auth()->check() ? route('resumes.create') : route('register') }}" class="pricing-cta-btn">
          <span>{{ auth()->check() ? 'Open Resume Builder' : 'Start Free Now' }}</span>
          <x-icon name="arrow-right" size="16" />
        </a>
      </section>
    </div>
  </section>

  <!-- Single Template Picker Modal -->
  <dialog id="singleTemplatePickerModal" style="max-width: 780px; width: min(780px, calc(100vw - 24px)); border: none; border-radius: 16px; padding: 0; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.28); background: #ffffff; color: #0f172a; max-height: 88dvh; overflow: hidden;">
    <div style="display: flex; flex-direction: column; max-height: 88dvh;">
      <div style="padding: 20px 24px; border-bottom: 1px solid #e2e8f0; display: flex; align-items: flex-start; justify-content: space-between; gap: 12px;">
        <div>
          <h3 style="margin: 0; font-size: 19px; font-weight: 700; color: #0f172a;">Choose a template to unlock ($2.99)</h3>
          <p style="margin: 4px 0 0; font-size: 13.5px; color: #64748b;">Pick any premium design for permanent access and unlimited PDF exports.</p>
        </div>
        <button type="button" id="closeSingleTemplateModal" aria-label="Close" style="background: #f1f5f9; border: none; width: 32px; height: 32px; border-radius: 50%; font-size: 20px; line-height: 1; cursor: pointer; color: #475569; flex-shrink: 0;">&times;</button>
      </div>
      <div id="singleTemplateGrid" style="padding: 20px 24px; overflow-y: auto; display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 14px; background: #f8fafc;"></div>
      <div style="padding: 14px 24px; border-top: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; background: #ffffff;">
        <span id="selectedTemplateLabel" style="font-size: 13.5px; color: #475569;">Select a template above</span>
        <div style="display: flex; gap: 8px; margin-left: auto;">
          <button type="button" id="cancelSingleTemplateBtn" class="btn btn-secondary btn-sm">Cancel</button>
          <button type="button" id="confirmSingleTemplateBtn" class="btn btn-primary btn-sm" disabled>Continue to Checkout ($2.99)</button>
        </div>
      </div>
    </div>
  </dialog>
</main>
@endsection

@push('scripts')
<script src="{{ asset('js/render.js?v=atelier') }}"></script>
<script>
  let pendingSingleProductId = '';
  let selectedSingleTemplate = '';

  function openSingleTemplatePicker(btn) {
    pendingSingleProductId = (btn && btn.dataset && btn.dataset.productId) ? btn.dataset.productId : '';
    const modal = document.getElementById('singleTemplatePickerModal');
    const grid = document.getElementById('singleTemplateGrid');
    const confirmBtn = document.getElementById('confirmSingleTemplateBtn');
    const label = document.getElementById('selectedTemplateLabel');
    if (!modal || !grid) return;

    if (!grid.dataset.populated && window.CVRender && Array.isArray(window.CVRender.TEMPLATES)) {
      const paidTemplates = window.CVRender.TEMPLATES.filter((t) => t.id !== 'classic' && t.id !== 'classic-minimal');
      paidTemplates.forEach((tpl) => {
        const card = document.createElement('button');
        card.type = 'button';
        card.dataset.templateId = tpl.id;
        card.dataset.templateName = tpl.name;
        card.style.cssText = 'text-align: left; background: #ffffff; border: 2px solid #e2e8f0; border-radius: 10px; padding: 10px; cursor: pointer; transition: border-color 0.15s, box-shadow 0.15s; display: flex; flex-direction: column; gap: 8px;';

        const thumbWrap = document.createElement('div');
        thumbWrap.className = 'thumb';
        thumbWrap.style.cssText = 'width: 100%; border-radius: 6px; overflow: hidden; border: 1px solid #e2e8f0; pointer-events: none;';
        if (typeof window.CVRender.mountThumb === 'function') {
          window.CVRender.mountThumb(thumbWrap, tpl.id, tpl.color);
        }

        const title = document.createElement('div');
        title.style.cssText = 'font-size: 13px; font-weight: 600; color: #0f172a;';
        title.textContent = tpl.name;

        card.appendChild(thumbWrap);
        card.appendChild(title);

        card.addEventListener('click', () => {
          grid.querySelectorAll('button[data-template-id]').forEach((el) => {
            el.style.borderColor = '#e2e8f0';
            el.style.boxShadow = 'none';
          });
          card.style.borderColor = '#2563eb';
          card.style.boxShadow = '0 0 0 3px rgba(37, 99, 235, 0.15)';
          selectedSingleTemplate = tpl.id;
          if (label) label.innerHTML = 'Selected: <strong>' + tpl.name + '</strong>';
          if (confirmBtn) confirmBtn.disabled = false;
        });

        grid.appendChild(card);
      });
      grid.dataset.populated = '1';
    }

    selectedSingleTemplate = '';
    if (confirmBtn) confirmBtn.disabled = true;
    if (label) label.textContent = 'Select a template above';
    grid.querySelectorAll('button[data-template-id]').forEach((el) => {
      el.style.borderColor = '#e2e8f0';
      el.style.boxShadow = 'none';
    });

    modal.showModal();
  }

  (function () {
    const modal = document.getElementById('singleTemplatePickerModal');
    const closeBtn = document.getElementById('closeSingleTemplateModal');
    const cancelBtn = document.getElementById('cancelSingleTemplateBtn');
    const confirmBtn = document.getElementById('confirmSingleTemplateBtn');

    [closeBtn, cancelBtn].forEach((b) => {
      if (b && modal) b.addEventListener('click', () => modal.close());
    });
    if (modal) {
      modal.addEventListener('click', (e) => {
        if (e.target === modal) modal.close();
      });
    }
    if (confirmBtn && modal) {
      confirmBtn.addEventListener('click', () => {
        if (!selectedSingleTemplate) return;
        modal.close();
        startPlanCheckout('single', pendingSingleProductId, selectedSingleTemplate);
      });
    }
  })();

  function startPlanCheckout(planOrEl, productId = '', templateSlug = '') {
    let planKey = planOrEl;
    if (planOrEl && typeof planOrEl === 'object' && planOrEl.dataset) {
      planKey = planOrEl.dataset.plan || '';
      productId = planOrEl.dataset.productId || '';
      templateSlug = planOrEl.dataset.template || '';
    }

    const isAuthenticated = @json(auth()->check());
    const hasDodoConfigured = @json(!empty(config('services.dodo.api_key')));

    if (hasDodoConfigured && typeof openDodoCheckout === 'function') {
      openDodoCheckout(productId || planKey, templateSlug);
      return;
    }

    if (!isAuthenticated) {
      window.location.href = @json(route('register'));
      return;
    }

    const checkoutUrl = new URL(@json(route('checkout')), window.location.origin);
    checkoutUrl.searchParams.set('plan', planKey);
    if (templateSlug) {
      checkoutUrl.searchParams.set('template', templateSlug);
    }
    window.location.href = checkoutUrl.toString();
  }
</script>
@endpush
