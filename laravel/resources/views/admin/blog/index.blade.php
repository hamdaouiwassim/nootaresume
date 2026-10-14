@extends('layouts.admin')

@section('title', 'Blog Posts — Admin HResume')

@section('content')
  <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 24px;">
    <div>
      <h1 style="font-size: 26px; margin: 0 0 6px; font-weight: 700;">Blog Posts</h1>
      <p style="color: #64748b; margin: 0; font-size: 14.5px;">Manage articles, career guides, and resume advice.</p>
    </div>
    <a href="{{ route('admin.blog.create') }}" class="btn btn-primary" style="background: #2563eb; color: #fff; padding: 10px 18px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 14px; display: inline-flex; align-items: center; gap: 6px;">
      <svg viewBox="0 0 20 20" width="16" height="16" fill="currentColor"><path d="M10 4a1 1 0 011 1v4h4a1 1 0 110 2h-4v4a1 1 0 11-2 0v-4H5a1 1 0 110-2h4V5a1 1 0 011-1z"/></svg>
      Write New Post
    </a>
  </div>

  <div class="admin-card" style="margin-bottom: 24px;">
    <div style="padding: 16px 20px; background: #ffffff; border-bottom: 1px solid #e2e8f0;">
      <form action="{{ route('admin.blog.index') }}" method="GET" style="display: flex; gap: 12px; flex-wrap: wrap;">
        <div style="flex: 1; min-width: 220px;">
          <input type="text" name="search" value="{{ request('search') }}" placeholder="Search title, category, excerpt..." style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 14px;">
        </div>
        <div style="width: 160px;">
          <select name="status" style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 14px; background: #fff;">
            <option value="">All Statuses</option>
            <option value="published" {{ request('status') === 'published' ? 'selected' : '' }}>Published</option>
            <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Drafts</option>
          </select>
        </div>
        @if($categories->isNotEmpty())
          <div style="width: 160px;">
            <select name="category" style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 14px; background: #fff;">
              <option value="">All Categories</option>
              @foreach($categories as $cat)
                <option value="{{ $cat }}" {{ request('category') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
              @endforeach
            </select>
          </div>
        @endif
        <button type="submit" class="btn btn-secondary btn-sm" style="padding: 8px 14px; border: 1px solid #cbd5e1; border-radius: 6px; background: #f8fafc; font-weight: 500; cursor: pointer;">Filter</button>
        @if(request()->hasAny(['search', 'status', 'category']))
          <a href="{{ route('admin.blog.index') }}" class="btn btn-ghost btn-sm" style="padding: 8px 12px; color: #64748b; text-decoration: none; font-size: 13px;">Reset</a>
        @endif
      </form>
    </div>

    <table class="admin-table">
      <thead>
        <tr>
          <th>Post</th>
          <th>Category</th>
          <th>Status</th>
          <th>Views</th>
          <th>Date</th>
          <th style="text-align: right;">Actions</th>
        </tr>
      </thead>
      <tbody>
        @forelse($posts as $post)
          <tr>
            <td style="max-width: 360px;">
              <div style="display: flex; align-items: center; gap: 12px;">
                <div style="width: 48px; height: 48px; border-radius: 6px; overflow: hidden; background: #e2e8f0; flex-shrink: 0; display: flex; align-items: center; justify-content: center;">
                  @if($post->featured_image)
                    <img src="{{ Str::startsWith($post->featured_image, ['http://', 'https://']) ? $post->featured_image : asset($post->featured_image) }}" alt="" style="width: 100%; height: 100%; object-fit: cover;">
                  @else
                    <span style="font-size: 18px; color: #94a3b8;">📝</span>
                  @endif
                </div>
                <div style="min-width: 0;">
                  <div style="font-weight: 600; color: #0f172a; margin-bottom: 2px;">
                    <a href="{{ route('admin.blog.edit', $post) }}" style="color: inherit; text-decoration: none;">{{ $post->title }}</a>
                  </div>
                  <div style="color: #64748b; font-size: 12.5px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 260px;">
                    {{ $post->excerpt ?: Str::limit(strip_tags($post->content), 80) }}
                  </div>
                </div>
              </div>
            </td>
            <td>
              <span class="badge-pill" style="background: #f1f5f9; color: #334155;">{{ $post->category ?: 'General' }}</span>
            </td>
            <td>
              @if($post->status === 'published')
                <span class="badge-pill" style="background: #ecfdf5; color: #065f46; font-weight: 600;">Published</span>
              @else
                <span class="badge-pill" style="background: #fef3c7; color: #92400e; font-weight: 600;">Draft</span>
              @endif
            </td>
            <td>
              <span style="font-weight: 600; color: #0f172a;">{{ number_format($post->views) }}</span>
            </td>
            <td>
              <span style="color: #64748b; font-size: 13px;">{{ $post->published_at ? $post->published_at->format('M j, Y') : $post->created_at->format('M j, Y') }}</span>
            </td>
            <td style="text-align: right;">
              <div style="display: flex; gap: 8px; justify-content: flex-end; align-items: center;">
                <a href="{{ route('blog.show', $post->slug) }}" target="_blank" title="View Public Post" style="color: #64748b; padding: 4px; display: inline-flex;">
                  <svg viewBox="0 0 20 20" width="16" height="16" fill="currentColor"><path d="M10 12a2 2 0 100-4 2 2 0 000 4z"/><path fill-rule="evenodd" d="M.458 10C1.732 5.943 5.522 3 10 3s8.268 2.943 9.542 7c-1.274 4.057-5.064 7-9.542 7S1.732 14.057.458 10zM14 10a4 4 0 11-8 0 4 4 0 018 0z" clip-rule="evenodd"/></svg>
                </a>
                <a href="{{ route('admin.blog.edit', $post) }}" class="btn btn-sm btn-secondary" style="padding: 4px 10px; font-size: 12px; border: 1px solid #cbd5e1; border-radius: 5px; text-decoration: none; color: #0f172a;">Edit</a>
                
                <form action="{{ route('admin.blog.toggle-status', $post) }}" method="POST" style="margin: 0;">
                  @csrf
                  @method('PATCH')
                  <button type="submit" class="btn btn-sm btn-ghost" style="padding: 4px 8px; font-size: 12px; color: #475569; background: none; border: 1px solid #e2e8f0; border-radius: 5px; cursor: pointer;">
                    {{ $post->status === 'published' ? 'Unpublish' : 'Publish' }}
                  </button>
                </form>

                <form action="{{ route('admin.blog.destroy', $post) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this post?');" style="margin: 0;">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="btn btn-sm btn-ghost" style="color: #ef4444; background: none; border: none; cursor: pointer; padding: 4px;" title="Delete">
                    <svg viewBox="0 0 20 20" width="15" height="15" fill="currentColor"><path fill-rule="evenodd" d="M8.75 1A2.75 2.75 0 006 3.75v.443c-.795.077-1.584.176-2.365.298a.75.75 0 10.23 1.482l.149-.022.841 10.518A2.75 2.75 0 007.596 19h4.807a2.75 2.75 0 002.742-2.53l.841-10.52.149.023a.75.75 0 00.23-1.482A41.03 41.03 0 0014 4.193V3.75A2.75 2.75 0 0011.25 1h-2.5zM10 4c.84 0 1.673.025 2.5.075V3.75c0-.69-.56-1.25-1.25-1.25h-2.5c-.69 0-1.25.56-1.25 1.25v.325C8.327 4.025 9.16 4 10 4z" clip-rule="evenodd"/></svg>
                  </button>
                </form>
              </div>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="6" style="text-align: center; color: #94a3b8; padding: 36px;">
              No blog posts found. <a href="{{ route('admin.blog.create') }}" style="color: #2563eb;">Write your first article</a>.
            </td>
          </tr>
        @endforelse
      </tbody>
    </table>

    @if($posts->hasPages())
      <div style="padding: 16px 20px; border-top: 1px solid #e2e8f0;">
        {{ $posts->links() }}
      </div>
    @endif
  </div>
@endsection
