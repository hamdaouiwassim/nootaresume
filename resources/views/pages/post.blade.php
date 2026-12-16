@extends('layouts.app')

@section('title', $post->title . ' — NootaResume')
@section('meta_description', $post->excerpt)
@section('og_type', 'article')
@if($post->featured_image)
  @section('og_image', Str::startsWith($post->featured_image, ['http://', 'https://']) ? $post->featured_image : asset($post->featured_image))
@endif
@section('page_name', 'post')

@push('head')
<script type="application/ld+json">
{!! json_encode(array_filter([
    '@context' => 'https://schema.org',
    '@type' => 'BlogPosting',
    'headline' => $post->title,
    'description' => $post->excerpt,
    'datePublished' => ($post->published_at ?? $post->created_at)?->toIso8601String(),
    'dateModified' => $post->updated_at?->toIso8601String(),
    'image' => $post->featured_image
        ? (Str::startsWith($post->featured_image, ['http://', 'https://']) ? $post->featured_image : asset($post->featured_image))
        : asset('images/logos/apple-touch-icon.png'),
    'author' => [
        '@type' => 'Organization',
        'name' => 'NootaResume',
    ],
    'publisher' => [
        '@type' => 'Organization',
        'name' => 'NootaResume',
        'logo' => [
            '@type' => 'ImageObject',
            'url' => asset('images/logos/apple-touch-icon.png'),
        ],
    ],
]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>
@endpush

@section('content')
  @php
    $coverPresets = [
      ['template' => 'executive', 'color' => '#0f3a5c'],
      ['template' => 'modern', 'color' => '#059669'],
      ['template' => 'classic', 'color' => '#2f54eb'],
    ];
  @endphp

  <main class="article-page">
    <div class="container">
      <article class="article" id="article">
        <a href="{{ route('blog.index') }}" class="article-back">&larr; All articles</a>
        
        <p class="post-meta">
          <span class="post-category">{{ $post->category }}</span> · 
          {{ $post->published_at ? $post->published_at->format('F j, Y') : $post->created_at->format('F j, Y') }} · 
          {{ $post->reading_time ?: '5 min read' }}
        </p>

        <h1>{{ $post->title }}</h1>
        <p class="article-lead">{{ $post->excerpt }}</p>

        @if($post->featured_image)
          <div class="post-cover post-cover--hero">
            <img src="{{ Str::startsWith($post->featured_image, ['http://', 'https://']) ? $post->featured_image : asset($post->featured_image) }}" alt="{{ $post->title }}" loading="lazy">
          </div>
        @else
          <div class="post-cover post-cover--art post-cover--hero" style="--cover: #2f54eb;">
            <div data-cover-thumb data-template="classic" data-color="#2f54eb"></div>
          </div>
        @endif

        <div class="prose">
          {!! $post->content !!}
        </div>

        <div class="article-cta">
          <div>
            <h2>Put it into practice</h2>
            <p>Build your resume with a live preview and download it as a PDF.</p>
          </div>
          <a href="{{ auth()->check() ? route('resumes.index') : route('register') }}" class="btn btn-primary">Create your resume</a>
        </div>
      </article>

      @if($related->isNotEmpty())
        <div class="more-posts" id="morePosts">
          <h2>More articles</h2>
          <div class="post-grid">
            @foreach($related as $i => $r)
              @php
                $preset = $coverPresets[$i % count($coverPresets)];
              @endphp
              <a class="post-card" href="{{ route('blog.show', $r->slug) }}">
                @if($r->featured_image)
                  <div class="post-cover">
                    <img src="{{ Str::startsWith($r->featured_image, ['http://', 'https://']) ? $r->featured_image : asset($r->featured_image) }}" alt="" loading="lazy">
                  </div>
                @else
                  <div class="post-cover post-cover--art" style="--cover: {{ $preset['color'] }};">
                    <div data-cover-thumb data-template="{{ $preset['template'] }}" data-color="{{ $preset['color'] }}"></div>
                  </div>
                @endif

                <div class="post-card-body">
                  <p class="post-meta">
                    <span class="post-category">{{ $r->category }}</span> · 
                    {{ $r->reading_time ?: '4 min read' }}
                  </p>
                  <h2>{{ $r->title }}</h2>
                  <p>{{ Str::limit($r->excerpt, 90) }}</p>
                  <span class="read-more">Read article</span>
                </div>
              </a>
            @endforeach
          </div>
        </div>
      @endif
    </div>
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
