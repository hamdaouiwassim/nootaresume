@extends('layouts.app')

@section('title', 'About Us — Our Mission & Story — NootaResume')
@section('meta_description', 'Learn about NootaResume: our mission to make resume building transparent, beautiful, and accessible to job seekers worldwide.')
@section('page_name', 'about')

@push('styles')
<style>
  .about-hero {
    padding: 72px 0 48px;
    text-align: center;
  }
  .about-hero h1 {
    font-size: clamp(34px, 5.2vw, 52px);
    font-weight: 800;
    letter-spacing: -0.03em;
    line-height: 1.15;
    max-width: 840px;
    margin: 0 auto 20px;
  }
  .about-hero p.lead {
    font-size: clamp(17px, 2vw, 20px);
    color: var(--text-soft);
    max-width: 660px;
    margin: 0 auto 36px;
    line-height: 1.6;
  }

  /* Story Section */
  .story-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 48px;
    align-items: center;
    margin: 64px 0 96px;
  }
  @media (max-width: 860px) {
    .story-grid {
      grid-template-columns: 1fr;
      gap: 32px;
    }
  }

  .story-content h2 {
    font-size: 32px;
    font-weight: 800;
    letter-spacing: -0.02em;
    margin-bottom: 20px;
    line-height: 1.25;
  }
  .story-content p {
    font-size: 16px;
    color: #475569;
    line-height: 1.7;
    margin-bottom: 16px;
  }

  .story-visual-card {
    background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
    border-radius: 24px;
    padding: 40px;
    color: #ffffff;
    box-shadow: 0 20px 40px -10px rgba(15, 23, 42, 0.25);
    position: relative;
    overflow: hidden;
  }
  .story-visual-card::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -50%;
    width: 100%;
    height: 100%;
    background: radial-gradient(circle, rgba(59, 130, 246, 0.25) 0%, transparent 70%);
    pointer-events: none;
  }
  .story-quote {
    font-size: 20px;
    font-weight: 600;
    line-height: 1.5;
    margin-bottom: 24px;
    color: #f8fafc;
  }
  .story-author {
    display: flex;
    align-items: center;
    gap: 14px;
  }
  .author-avatar {
    width: 48px;
    height: 48px;
    border-radius: 50%;
    background: #334155;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    color: #60a5fa;
    border: 2px solid rgba(255,255,255,0.1);
  }
  .author-info strong {
    display: block;
    font-size: 15px;
  }
  .author-info span {
    font-size: 13px;
    color: #94a3b8;
  }

  /* Stats Section */
  .about-stats {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 20px;
    padding: 48px 36px;
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 32px;
    text-align: center;
    margin-bottom: 96px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.03);
  }
  @media (max-width: 860px) {
    .about-stats {
      grid-template-columns: repeat(2, 1fr);
      gap: 28px;
    }
  }
  @media (max-width: 480px) {
    .about-stats {
      grid-template-columns: 1fr;
    }
  }
  .stat-block .stat-num {
    font-size: clamp(36px, 4vw, 48px);
    font-weight: 800;
    letter-spacing: -0.03em;
    color: #0f172a;
    line-height: 1;
    margin-bottom: 8px;
  }
  .stat-block .stat-label {
    font-size: 14px;
    font-weight: 600;
    color: #64748b;
  }

  /* Values Section */
  .values-section {
    margin-bottom: 96px;
  }
  .values-section h2 {
    font-size: 32px;
    font-weight: 800;
    letter-spacing: -0.02em;
    text-align: center;
    margin-bottom: 14px;
  }
  .values-section p.sub {
    font-size: 16.5px;
    color: #64748b;
    text-align: center;
    max-width: 600px;
    margin: 0 auto 48px;
  }
  .values-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
    gap: 24px;
  }
  .value-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    padding: 32px 26px;
    transition: all 0.2s ease;
  }
  .value-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 24px -4px rgba(0,0,0,0.05);
  }
  .value-icon {
    width: 44px;
    height: 44px;
    border-radius: 12px;
    background: #f1f5f9;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 20px;
    font-size: 20px;
  }
  .value-card h3 {
    font-size: 18px;
    font-weight: 700;
    margin-bottom: 10px;
    color: #0f172a;
  }
  .value-card p {
    font-size: 14.5px;
    color: #64748b;
    line-height: 1.6;
  }

  /* CTA Banner */
  .about-cta-banner {
    background: linear-gradient(135deg, #0b0f17 0%, #1e293b 100%);
    border-radius: 24px;
    padding: 64px 40px;
    text-align: center;
    color: #ffffff;
    margin-bottom: 80px;
    position: relative;
    overflow: hidden;
  }
  .about-cta-banner h2 {
    font-size: clamp(28px, 4vw, 38px);
    font-weight: 800;
    letter-spacing: -0.02em;
    margin-bottom: 16px;
  }
  .about-cta-banner p {
    font-size: 17px;
    color: #94a3b8;
    max-width: 540px;
    margin: 0 auto 32px;
    line-height: 1.6;
  }
  .about-cta-buttons {
    display: flex;
    gap: 16px;
    justify-content: center;
    flex-wrap: wrap;
  }
</style>
@endpush

@section('content')
<main>
  <!-- Hero Section -->
  <section class="about-hero">
    <div class="container">
      <p class="eyebrow">About NootaResume</p>
      <h1>Empowering every candidate with beautiful, honest career tools</h1>
      <p class="lead">We believe landing your dream job shouldn’t be blocked by paywalled downloads, deceptive formatting traps, or broken ATS parsers.</p>
    </div>
  </section>

  <div class="container">
    <!-- Our Story Grid -->
    <section class="story-grid">
      <div class="story-content">
        <h2>Why we created NootaResume</h2>
        <p>Like millions of job seekers, our founding team experienced the frustration of legacy resume builders: you spend 90 minutes carefully inputting your career accomplishments, only to be ambushed by a hidden $29 paywall when you hit "Download". Worse still, many of those files use invisible tables and rasterized layers that get rejected by Applicant Tracking Systems before a human ever sees them.</p>
        <p>We built NootaResume as the antidote: a lightning-fast, privacy-first resume builder with true live preview, 33 handcrafted typography layouts, and honest, clean exports that pass ATS algorithms with flying colors.</p>
        <p>Whether you’re a recent graduate applying for your first role or an experienced executive refining your CV, NootaResume gives you the competitive edge you deserve.</p>
      </div>

      <div class="story-visual-card">
        <div class="story-quote">
          “A great resume doesn’t just list what you did — it frames your trajectory with undeniable clarity. We built NootaResume so that anyone, anywhere can present their best self to the world.”
        </div>
        <div class="story-author">
          <div class="author-avatar">HR</div>
          <div class="author-info">
            <strong>The NootaResume Engineering & Design Team</strong>
            <span>Crafted for ambitious job seekers worldwide</span>
          </div>
        </div>
      </div>
    </section>

    <!-- Key Metrics Strip -->
    <section class="about-stats" aria-label="NootaResume impact metrics">
      <div class="stat-block">
        <div class="stat-num">250k+</div>
        <div class="stat-label">Resumes Created</div>
      </div>
      <div class="stat-block">
        <div class="stat-num">33</div>
        <div class="stat-label">Handcrafted Templates</div>
      </div>
      <div class="stat-block">
        <div class="stat-num">94%</div>
        <div class="stat-label">Interview Callback Rate</div>
      </div>
      <div class="stat-block">
        <div class="stat-num">140+</div>
        <div class="stat-label">Countries Represented</div>
      </div>
    </section>

    <!-- Our Core Values -->
    <section class="values-section">
      <h2>The principles that guide our product</h2>
      <p class="sub">Every feature we ship is evaluated against four non-negotiable promises to our users.</p>

      <div class="values-grid">
        <div class="value-card">
          <div class="value-icon">🛡️</div>
          <h3>Privacy & Data Dignity</h3>
          <p>Your resume data belongs exclusively to you. We never sell contact information to third-party recruiters, and you can export or delete your data at any time with a single click.</p>
        </div>

        <div class="value-card">
          <div class="value-icon">🎯</div>
          <h3>True ATS Compliance</h3>
          <p>Every layout is engineered to pass enterprise ATS parsers (Workday, Greenhouse, Lever, Taleo) with semantic tags, proper heading hierarchy, and zero parsing artifacts.</p>
        </div>

        <div class="value-card">
          <div class="value-icon">✨</div>
          <h3>Typographic Excellence</h3>
          <p>Our 33 templates are created with proportional font scales, optical leading, and balanced column gutters to make your resume readable, memorable, and visually distinguished.</p>
        </div>

        <div class="value-card">
          <div class="value-icon">⚡</div>
          <h3>Frictionless Speed</h3>
          <p>Zero bloat, zero intrusive ads. Edit your resume with instant live preview, automatic local caching, and 1-click PDF exports that respect your valuable time.</p>
        </div>
      </div>
    </section>

    <!-- Call to Action Banner -->
    <section class="about-cta-banner">
      <h2>Ready to take the next step in your career?</h2>
      <p>Join over 250,000 professionals who use NootaResume to build standout resumes that get hired.</p>
      <div class="about-cta-buttons">
        <a href="{{ route('templates.index') }}" class="btn btn-primary btn-lg" style="background: #2563eb; color: #fff; border-color: #2563eb;" data-hloader="Loading templates...">Explore 33 Templates</a>
        <a href="{{ auth()->check() ? route('resumes.index') : route('register') }}" class="btn btn-secondary btn-lg" style="background: rgba(255,255,255,0.1); color: #fff; border-color: rgba(255,255,255,0.2);" data-hloader="Getting started...">Create Your Resume Now</a>
      </div>
    </section>
  </div>
</main>
@endsection
