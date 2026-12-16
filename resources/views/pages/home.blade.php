@extends('layouts.app')

@section('title', 'NootaResume — Free Professional Resume Builder')
@section('meta_description', 'Build an ATS-friendly resume in minutes with 35+ templates, live preview, cover letter builder, and vector PDF export. Zero hidden subscriptions.')
@section('page_name', 'home')

@push('head')
<script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'Organization',
            'name' => 'NootaResume',
            'url' => route('home'),
            'logo' => asset('images/logos/apple-touch-icon.png'),
        ],
        [
            '@type' => 'SoftwareApplication',
            'name' => 'NootaResume',
            'applicationCategory' => 'BusinessApplication',
            'operatingSystem' => 'Web',
            'url' => route('home'),
            'offers' => [
                '@type' => 'Offer',
                'price' => '0',
                'priceCurrency' => 'USD',
            ],
        ],
        [
            '@type' => 'FAQPage',
            'mainEntity' => [
                [
                    '@type' => 'Question',
                    'name' => 'Is NootaResume free, and how do paid passes work?',
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => 'You can build, customize, and preview your resume across 35+ templates for free, download 1 free ATS PDF on the Classic template, and export JSON/plain-text anytime. Paid passes (14-Day Career Sprint at $6.99 or Annual Career Pass at $29/year) are one-time purchases with zero auto-renewals.',
                    ],
                ],
                [
                    '@type' => 'Question',
                    'name' => 'How are PDFs generated, and are they ATS-compliant?',
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => 'Every PDF is rendered server-side as a true vector A4 document with selectable text layers and clean heading hierarchy for ATS parsers like Greenhouse, Lever, and Workday.',
                    ],
                ],
                [
                    '@type' => 'Question',
                    'name' => 'Are there any recurring subscriptions or auto-renewals?',
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => 'No. Paid passes are one-time purchases with zero auto-renewals or surprise charges.',
                    ],
                ],
            ],
        ],
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>
@endpush

@section('content')
  <main>
    <section class="hero">
      <div class="hero-bg" aria-hidden="true">
        <span class="blob blob--1"></span>
        <span class="blob blob--2"></span>
        <span class="blob blob--3"></span>
        <span class="hero-grid"></span>
      </div>
      <div class="container hero-inner">
        <div class="hero-copy">
          <p class="eyebrow eyebrow--pill" data-reveal><span class="pulse-dot"></span>Free resume builder</p>
          <h1 data-reveal>Build a resume that gets you <span class="text-gradient">noticed.</span></h1>
          <p class="lead" data-reveal>Fill in your details, pick a template and download a polished PDF. No design skills needed.</p>
          <div class="hero-cta" data-reveal>
            <a href="{{ auth()->check() ? route('resumes.index') : route('register') }}" class="btn btn-primary btn-lg btn-shine" data-cta>
              Create your resume
              <x-icon name="arrow-right" size="18" class="btn-arrow" />
            </a>
            <a href="{{ route('templates.index') }}" class="btn btn-secondary btn-lg">View templates</a>
          </div>
          <ul class="hero-checks" data-reveal>
            <li>Free forever</li>
            <li>Live preview</li>
            <li>Print-ready PDF</li>
          </ul>
        </div>
        <div class="hero-visual" data-reveal>
          <div class="hero-stack">
            <div class="hero-back" data-thumb="executive" aria-hidden="true"></div>
            <div class="hero-front" id="heroThumb" data-thumb="modern" data-color="#2f54eb"></div>

            <div class="float-chip float-chip--pdf">
              <span class="chip-icon chip-icon--green">
                <x-icon name="check" size="16" />
              </span>
              <span><strong>PDF ready</strong><span class="muted">A4 · print quality</span></span>
            </div>

            <div class="float-chip float-chip--colors">
              <span class="muted small">Accent color</span>
              <div class="swatches" id="heroSwatches" role="group" aria-label="Preview accent colors"></div>
            </div>

            <div class="float-chip float-chip--typing" aria-hidden="true">
              <span class="chip-icon">
                <x-icon name="edit-pencil" size="16" />
              </span>
              <span class="typing" id="heroTyping"></span>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section id="templates" class="section section--alt">
      <div class="container">
        <div class="section-head" data-reveal>
          <h2>Templates</h2>
          <p class="muted">Clean, readable layouts that work for any industry.</p>
        </div>
        <div class="template-grid" id="templateGrid"></div>
        <p class="section-more"><a href="{{ route('templates.index') }}" class="btn btn-secondary">Browse all templates</a></p>
      </div>
    </section>

    <section class="stats-strip" aria-label="NootaResume at a glance">
      <div class="container stats-strip-inner">
        <div class="stat-item" data-reveal>
          <div class="stat-icon-badge">
            <img src="{{ asset('images/icons/stat-templates.svg') }}" alt="" width="26" height="26">
          </div>
          <div class="stat-content">
            <strong><span data-count="33">0</span></strong>
            <span class="muted">Resume templates</span>
          </div>
        </div>
        <div class="stat-item" data-reveal>
          <div class="stat-icon-badge">
            <img src="{{ asset('images/icons/stat-colors.svg') }}" alt="" width="26" height="26">
          </div>
          <div class="stat-content">
            <strong><span data-count="7">0</span></strong>
            <span class="muted">Accent colors each</span>
          </div>
        </div>
        <div class="stat-item" data-reveal>
          <div class="stat-icon-badge">
            <img src="{{ asset('images/icons/stat-free.svg') }}" alt="" width="26" height="26">
          </div>
          <div class="stat-content">
            <strong><span data-count="100">0</span>%</strong>
            <span class="muted">Free, no watermark</span>
          </div>
        </div>
        <div class="stat-item" data-reveal>
          <div class="stat-icon-badge">
            <img src="{{ asset('images/icons/stat-privacy.svg') }}" alt="" width="26" height="26">
          </div>
          <div class="stat-content">
            <strong><span data-count="100">0</span>%</strong>
            <span class="muted">Private & Secure Cloud</span>
          </div>
        </div>
      </div>
    </section>

    <section id="how" class="section section--alt">
      <div class="container">
        <div class="section-head" data-reveal>
          <h2>How it works</h2>
          <p class="muted">Three steps from a blank page to a finished resume.</p>
        </div>
        <div class="steps steps--connected" data-reveal-trigger>
          <div class="step" data-reveal>
            <span class="step-icon">
              <x-icon name="page" size="22" />
            </span>
            <span class="step-num">01</span>
            <h3>Add your details</h3>
            <p class="muted">Experience, education and skills in a simple, guided form.</p>
          </div>
          <div class="step" data-reveal>
            <span class="step-icon">
              <x-icon name="view-grid" size="22" />
            </span>
            <span class="step-num">02</span>
            <h3>Choose a template</h3>
            <p class="muted">Switch designs and colors at any time. Your content stays in place.</p>
          </div>
          <div class="step" data-reveal>
            <span class="step-icon">
              <x-icon name="download" size="22" />
            </span>
            <span class="step-num">03</span>
            <h3>Download as PDF</h3>
            <p class="muted">Export a print-ready A4 file you can send to any employer.</p>
          </div>
        </div>
      </div>
    </section>

    <section id="features" class="section">
      <div class="container">
        <div class="section-head" data-reveal>
          <h2>Everything you need, nothing you don't</h2>
          <p class="muted">A focused editor that keeps you moving toward a finished resume.</p>
        </div>
        <div class="features">
          <div class="feature" data-reveal>
            <span class="feature-icon" style="--c:#2f54eb">
              <x-icon name="eye" size="22" />
            </span>
            <h3>Live preview</h3>
            <p class="muted">See every change on the page as you type. What you see is what you download.</p>
          </div>
          <div class="feature" data-reveal>
            <span class="feature-icon" style="--c:#a43ad8">
              <x-icon name="palette" size="22" />
            </span>
            <h3>Templates &amp; colors</h3>
            <p class="muted">Try a new layout or accent color in one click. Your content reflows automatically.</p>
          </div>
          <div class="feature" data-reveal>
            <span class="feature-icon" style="--c:#0f766e">
              <x-icon name="copy" size="22" />
            </span>
            <h3>Multiple versions</h3>
            <p class="muted">Duplicate a resume and tailor it for each role you apply to.</p>
          </div>
          <div class="feature" data-reveal>
            <span class="feature-icon" style="--c:#b45309">
              <x-icon name="lock" size="22" />
            </span>
            <h3>Private by default</h3>
            <p class="muted">Your resumes are stored safely and securely. Full control over your data.</p>
          </div>
          <div class="feature" data-reveal>
            <span class="feature-icon" style="--c:#9f1239">
              <x-icon name="user" size="22" />
            </span>
            <h3>Photo support</h3>
            <p class="muted">Add a profile photo to templates designed to show one.</p>
          </div>
          <div class="feature" data-reveal>
            <span class="feature-icon" style="--c:#1f2937">
              <x-icon name="printer" size="22" />
            </span>
            <h3>Print-ready PDF</h3>
            <p class="muted">Clean A4 output that looks just as sharp on paper as on screen.</p>
          </div>
        </div>
      </div>
    </section>

    <section id="testimonials" class="section">
      <div class="container">
        <div class="section-head" data-reveal>
          <h2>What people say</h2>
          <p class="muted">Job seekers who built their resume with NootaResume.</p>
        </div>
        <div class="testimonials">
          @forelse($reviews as $rev)
            <figure class="testimonial" data-reveal>
              <span class="stars" aria-label="{{ $rev->rating }} out of 5">{{ str_repeat('★', $rev->rating) }}{{ str_repeat('☆', 5 - $rev->rating) }}</span>
              <blockquote>“{{ $rev->comment }}”</blockquote>
              <figcaption>
                <span class="testimonial-avatar">{{ strtoupper(substr($rev->user?->name ?? 'User', 0, 2)) }}</span>
                <span><strong>{{ $rev->user?->name ?? 'User' }}</strong><span class="muted">{{ $rev->title }}</span></span>
              </figcaption>
            </figure>
          @empty
            <figure class="testimonial" data-reveal>
              <span class="stars" aria-label="5 out of 5">★★★★★</span>
              <blockquote>“I had a clean, professional resume in about twenty minutes. Two weeks later I had three interviews lined up.”</blockquote>
              <figcaption>
                <span class="testimonial-avatar">DL</span>
                <span><strong>Daniel Lee</strong><span class="muted">Software Engineer</span></span>
              </figcaption>
            </figure>
            <figure class="testimonial" data-reveal>
              <span class="stars" aria-label="5 out of 5">★★★★★</span>
              <blockquote>“Keeping a separate version for each role I apply to used to be a mess. Now I just duplicate and adjust.”</blockquote>
              <figcaption>
                <span class="testimonial-avatar">MR</span>
                <span><strong>Maria Rossi</strong><span class="muted">Marketing Manager</span></span>
              </figcaption>
            </figure>
            <figure class="testimonial" data-reveal>
              <span class="stars" aria-label="5 out of 5">★★★★★</span>
              <blockquote>“The live preview is what sold me. I could see exactly how every change would look before downloading.”</blockquote>
              <figcaption>
                <span class="testimonial-avatar">AK</span>
                <span><strong>Amira Khalil</strong><span class="muted">Recent graduate</span></span>
              </figcaption>
            </figure>
          @endforelse
        </div>

        @auth
          <div style="margin-top: 36px; text-align: center;">
            <button type="button" class="btn btn-secondary btn-sm" onclick="document.getElementById('reviewDialog').showModal()">Share your feedback</button>
          </div>

          <dialog id="reviewDialog" onclick="if (event.target === this) this.close()" style="border: 1px solid var(--border, #e5e7eb); border-radius: 16px; padding: 0; max-width: 480px; width: min(480px, calc(100vw - 24px)); margin: auto; box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.25); background: #ffffff; color: #0f172a; overflow: hidden;">
            <div style="padding: 20px 24px; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: flex-start; gap: 12px;">
              <div>
                <h3 style="margin: 0; font-size: 18px; font-weight: 700; color: #0f172a;">Share your experience</h3>
                <p style="margin: 4px 0 0; font-size: 13px; color: #64748b;">Your feedback helps other job seekers discover NootaResume.</p>
              </div>
              <button type="button" onclick="document.getElementById('reviewDialog').close()" aria-label="Close" style="background: #f1f5f9; border: none; width: 32px; height: 32px; border-radius: 50%; font-size: 20px; line-height: 1; cursor: pointer; color: #475569; flex-shrink: 0; display: inline-flex; align-items: center; justify-content: center;">&times;</button>
            </div>
            <form action="{{ route('reviews.store') }}" method="POST" style="padding: 22px 24px 24px;">
              @csrf
              <div style="margin-bottom: 16px;">
                <label style="display: block; font-weight: 600; font-size: 13.5px; color: #1e293b; margin-bottom: 8px;">Rating</label>
                <input type="hidden" name="rating" id="reviewRatingInput" value="5">
                <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                  <div id="reviewStars" role="radiogroup" aria-label="Rating" style="display: inline-flex; gap: 4px;">
                    @for($s = 1; $s <= 5; $s++)
                      <button type="button" class="review-star-btn" data-value="{{ $s }}" aria-label="{{ $s }} {{ Str::plural('star', $s) }}" style="background: none; border: none; padding: 2px; font-size: 26px; line-height: 1; cursor: pointer; color: #f59e0b; transition: transform 0.12s ease, color 0.12s ease;">★</button>
                    @endfor
                  </div>
                  <span id="reviewRatingLabel" style="font-size: 13px; font-weight: 600; color: #475569;">5 / 5 — Excellent</span>
                </div>
              </div>
              <div class="field" style="margin-bottom: 16px;">
                <label for="reviewTitle" style="display: block; font-weight: 600; font-size: 13.5px; color: #1e293b; margin-bottom: 6px;">Headline / Role</label>
                <input id="reviewTitle" type="text" name="title" placeholder="e.g. Product Designer, or Landed 3 interviews" required style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 10px; font: inherit; font-size: 14px; color: #0f172a; background: #ffffff;">
              </div>
              <div class="field" style="margin-bottom: 20px;">
                <label for="reviewComment" style="display: block; font-weight: 600; font-size: 13.5px; color: #1e293b; margin-bottom: 6px;">Your Review</label>
                <textarea id="reviewComment" name="comment" rows="3" placeholder="How did NootaResume help your job search?" required style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 10px; font: inherit; font-size: 14px; color: #0f172a; background: #ffffff; resize: vertical;"></textarea>
              </div>
              <div style="display: flex; gap: 10px; justify-content: flex-end; align-items: center; padding-top: 14px; border-top: 1px solid #f1f5f9;">
                <button type="button" class="btn btn-ghost btn-sm" onclick="document.getElementById('reviewDialog').close()">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm">Submit Review</button>
              </div>
            </form>
          </dialog>
          <script>
            (function () {
              const starsWrap = document.getElementById('reviewStars');
              const input = document.getElementById('reviewRatingInput');
              const label = document.getElementById('reviewRatingLabel');
              if (!starsWrap || !input || !label) return;
              const labels = {
                1: '1 / 5 — Poor',
                2: '2 / 5 — Needs Improvement',
                3: '3 / 5 — Average',
                4: '4 / 5 — Very Good',
                5: '5 / 5 — Excellent'
              };
              const paint = (val) => {
                starsWrap.querySelectorAll('.review-star-btn').forEach((btn) => {
                  const active = Number(btn.dataset.value) <= val;
                  btn.style.color = active ? '#f59e0b' : '#cbd5e1';
                });
              };
              starsWrap.addEventListener('mouseover', (e) => {
                const btn = e.target.closest('.review-star-btn');
                if (btn) paint(Number(btn.dataset.value));
              });
              starsWrap.addEventListener('mouseleave', () => paint(Number(input.value || 5)));
              starsWrap.addEventListener('click', (e) => {
                const btn = e.target.closest('.review-star-btn');
                if (!btn) return;
                const val = Number(btn.dataset.value);
                input.value = String(val);
                label.textContent = labels[val] || '';
                paint(val);
              });
            })();
          </script>
        @endauth
      </div>
    </section>

    <section id="faq" class="section section--alt">
      <div class="container">
        <div class="section-head" data-reveal>
          <h2>Questions</h2>
          <p class="muted">Everything you need to know about building resumes and cover letters.</p>
        </div>
        <div class="faq" data-reveal>
          <details open>
            <summary>Is NootaResume free, and how do paid passes work?</summary>
            <p>You can build, customize, and preview your resume across 35+ templates for free, plus download 1 free ATS PDF on the Classic template and export JSON/plain-text anytime. When you're ready to unlock more designs or features, choose a one-time pass powered by Dodo Payments: a <strong>Single Template Pass ($2.99)</strong>, a non-renewing <strong>14-Day Career Sprint ($6.99)</strong>, or the <strong>Annual Career Pass ($29/year)</strong>.</p>
          </details>
          <details>
            <summary>How are PDFs generated, and are they ATS-compliant?</summary>
            <p>Every PDF is rendered server-side as a crisp vector A4 document—no browser print dialog quirks or rasterized screenshots. Text stays cleanly selectable with proper heading hierarchy for ATS parsers like Greenhouse, Lever, and Workday, and you can check your live <strong>ATS Readiness Score</strong> right inside the editor.</p>
          </details>
          <details>
            <summary>Can I create Cover Letters too?</summary>
            <p>Yes. Alongside the resume editor, NootaResume includes a dedicated <strong>Cover Letter Builder</strong> (which can auto-fill sender details from your existing resume), exportable as a crisp A4 PDF.</p>
          </details>
          <details>
            <summary>Can I customize headings, colors, and fixed resume terms?</summary>
            <p>Yes. Every template includes 7 accent colors, section reordering, custom page breaks, and editable fixed resume terms so you can rename labels like “About me”, “Experience”, “Email address”, or “Present” to fit your industry or language.</p>
          </details>
          <details>
            <summary>Can I tailor multiple versions or import an existing resume?</summary>
            <p>Yes. Duplicate any resume or cover letter in one click to tailor it for specific roles, import an existing JSON Resume file, or download JSON backups and ATS plain-text (<code>.txt</code>) copies anytime.</p>
          </details>
          <details>
            <summary>Are there any recurring subscriptions or auto-renewals?</summary>
            <p>No. Our Single Template Pass ($2.99), 14-Day Career Sprint ($6.99), and Annual Career Pass ($29/year) are all one-time purchases with zero auto-renewals or surprise charges.</p>
          </details>
        </div>
      </div>
    </section>

    <section class="cta section section--cta">
      <div class="container">
        <div class="cta-box" data-reveal>
          <span class="cta-glow" aria-hidden="true"></span>
          <h2>Ready to start?</h2>
          <p>Your next resume is a few minutes away.</p>
          <a href="{{ auth()->check() ? route('resumes.index') : route('register') }}" class="btn btn-lg btn-shine" data-cta>Create your resume</a>
        </div>
      </div>
    </section>
  </main>
@endsection

@push('scripts')
  <script src="{{ asset('js/landing.js') }}"></script>
@endpush
