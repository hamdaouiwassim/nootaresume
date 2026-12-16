@extends('layouts.app')

@section('title', 'Blog — NootaResume')
@section('meta_description', 'Practical advice on writing resumes, career guidance, and finding your next job.')
@section('page_name', 'blog')

@section('content')
  @php
    $coverPresets = [
      ['template' => 'classic', 'color' => '#2f54eb'],
      ['template' => 'executive', 'color' => '#0f3a5c'],
      ['template' => 'modern', 'color' => '#059669'],
      ['template' => 'minimal', 'color' => '#7c3aed'],
      ['template' => 'compact', 'color' => '#d97706'],
      ['template' => 'toronto', 'color' => '#1e3a8a'],
    ];
  @endphp

  <main>
    <section class="page-hero">
      <div class="container">
        <p class="eyebrow">Blog</p>
        <h1>Resume and career advice</h1>
        <p>Practical guides to help you write a stronger resume and land your next role.</p>
      </div>
    </section>

    <section class="content-section">
      <div class="container">
        <div class="post-grid" id="postGrid">
          @forelse($posts as $i => $post)
            @php
              $preset = $coverPresets[$i % count($coverPresets)];
              $isFeatured = ($i === 0);
            @endphp
            <a class="post-card {{ $isFeatured ? 'post-card--featured' : '' }}" href="{{ route('blog.show', $post->slug) }}">
              @if($post->featured_image)
                <div class="post-cover">
                  <img src="{{ Str::startsWith($post->featured_image, ['http://', 'https://']) ? $post->featured_image : asset($post->featured_image) }}" alt="" loading="lazy">
                </div>
              @else
                <div class="post-cover post-cover--art" style="--cover: {{ $preset['color'] }};">
                  <div data-cover-thumb data-template="{{ $preset['template'] }}" data-color="{{ $preset['color'] }}"></div>
                </div>
              @endif

              <div class="post-card-body">
                <p class="post-meta">
                  <span class="post-category">{{ $post->category }}</span> · 
                  {{ $post->published_at ? $post->published_at->format('F j, Y') : $post->created_at->format('F j, Y') }} · 
                  {{ $post->reading_time ?: '4 min read' }}
                </p>
                <h2>{{ $post->title }}</h2>
                <p>{{ $post->excerpt }}</p>
                <span class="read-more">Read article</span>
              </div>
            </a>
          @empty
            <p class="muted">No blog posts found.</p>
          @endforelse
        </div>
      </div>
    </section>
  </main>
@endsection

@push('scripts')
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      document.querySelectorAll('[data-cover-thumb]').forEach(function (el) {
        if (window.CVRender && window.CVRender.mountThumb) {
          window.CVRender.mountThumb(el, window.CVRender.SAMPLE, el.dataset.template, el.dataset.color);
        }
      });
    });
  </script>
@endpush
