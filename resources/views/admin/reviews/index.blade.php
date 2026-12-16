@extends('layouts.admin')

@section('title', 'Review Moderation — Admin NootaResume')

@section('content')
  <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 24px;">
    <div>
      <h1 style="font-size: 26px; margin: 0 0 6px; font-weight: 700;">Reviews & Testimonials</h1>
      <p style="color: #64748b; margin: 0; font-size: 14.5px;">Moderate user reviews and choose which testimonials are shown on the homepage.</p>
    </div>
  </div>

  <div class="admin-card" style="margin-bottom: 24px;">
    <div style="padding: 16px 20px; background: #ffffff; border-bottom: 1px solid #e2e8f0;">
      <form action="{{ route('admin.reviews.index') }}" method="GET" style="display: flex; gap: 12px; flex-wrap: wrap;">
        <div style="flex: 1; min-width: 220px;">
          <input type="text" name="search" value="{{ request('search') }}" placeholder="Search reviews, user name or email..." style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 14px;">
        </div>
        <div style="width: 150px;">
          <select name="status" style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 14px; background: #fff;">
            <option value="">All Statuses</option>
            <option value="public" {{ request('status') === 'public' ? 'selected' : '' }}>Public (Live)</option>
            <option value="hidden" {{ request('status') === 'hidden' ? 'selected' : '' }}>Hidden / Pending</option>
          </select>
        </div>
        <div style="width: 140px;">
          <select name="rating" style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 14px; background: #fff;">
            <option value="">All Ratings</option>
            @for($i = 5; $i >= 1; $i--)
              <option value="{{ $i }}" {{ request('rating') == $i ? 'selected' : '' }}>{{ $i }} Stars ({{ str_repeat('★', $i) }})</option>
            @endfor
          </select>
        </div>
        <button type="submit" class="btn btn-secondary btn-sm" style="padding: 8px 14px; border: 1px solid #cbd5e1; border-radius: 6px; background: #f8fafc; font-weight: 500; cursor: pointer;">Filter</button>
        @if(request()->hasAny(['search', 'status', 'rating']))
          <a href="{{ route('admin.reviews.index') }}" class="btn btn-ghost btn-sm" style="padding: 8px 12px; color: #64748b; text-decoration: none; font-size: 13px;">Reset</a>
        @endif
      </form>
    </div>

    <table class="admin-table">
      <thead>
        <tr>
          <th>User</th>
          <th>Rating</th>
          <th>Feedback</th>
          <th>Status</th>
          <th>Date</th>
          <th style="text-align: right;">Actions</th>
        </tr>
      </thead>
      <tbody>
        @forelse($reviews as $rev)
          <tr>
            <td style="white-space: nowrap;">
              <div style="font-weight: 600; color: #0f172a;">{{ $rev->user?->name ?? 'Deleted User' }}</div>
              <div style="color: #64748b; font-size: 13px;">{{ $rev->user?->email ?? '—' }}</div>
            </td>
            <td>
              <div style="color: #eab308; font-size: 15px; letter-spacing: 1px;">
                @for($s = 1; $s <= 5; $s++)
                  {{ $s <= $rev->rating ? '★' : '☆' }}
                @endfor
              </div>
              <span style="font-size: 12px; color: #64748b; font-weight: 600;">{{ $rev->rating }}/5</span>
            </td>
            <td style="max-width: 360px;">
              @if($rev->title)
                <div style="font-weight: 600; color: #1e293b; font-size: 13.5px; margin-bottom: 2px;">{{ $rev->title }}</div>
              @endif
              <div style="color: #475569; font-size: 13px; line-height: 1.5;">
                {{ $rev->comment }}
              </div>
            </td>
            <td>
              @if($rev->is_public)
                <span class="badge-pill" style="background: #dcfce7; color: #15803d; font-weight: 600;">Live on Home</span>
              @else
                <span class="badge-pill" style="background: #f1f5f9; color: #64748b; font-weight: 500;">Hidden</span>
              @endif
            </td>
            <td style="color: #64748b; font-size: 13px; white-space: nowrap;">
              {{ $rev->created_at->format('M d, Y') }}
            </td>
            <td style="text-align: right; white-space: nowrap;">
              <div style="display: inline-flex; gap: 8px; align-items: center;">
                <form action="{{ route('admin.reviews.toggle-public', $rev) }}" method="POST" style="margin: 0;">
                  @csrf
                  @method('PATCH')
                  @if($rev->is_public)
                    <button type="submit" class="btn btn-sm" style="background: #fef3c7; color: #b45309; border: 1px solid #fde68a; padding: 6px 12px; border-radius: 6px; cursor: pointer; font-size: 12.5px; font-weight: 500;" title="Hide from public homepage">
                      Hide
                    </button>
                  @else
                    <button type="submit" class="btn btn-sm" style="background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; padding: 6px 12px; border-radius: 6px; cursor: pointer; font-size: 12.5px; font-weight: 600;" title="Approve and feature on public homepage">
                      Approve & Feature
                    </button>
                  @endif
                </form>

                <form action="{{ route('admin.reviews.destroy', $rev) }}" method="POST" onsubmit="return confirm('Delete this review permanently?');" style="margin: 0;">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="btn btn-sm" style="background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; padding: 6px 10px; border-radius: 6px; cursor: pointer; font-size: 12.5px;">
                    Delete
                  </button>
                </form>
              </div>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="6" style="text-align: center; padding: 48px; color: #64748b;">
              <div style="font-size: 24px; margin-bottom: 8px;">⭐</div>
              <div style="font-weight: 500;">No reviews found</div>
              <div style="font-size: 13px; margin-top: 4px;">User testimonials submitted through the app will show up here.</div>
            </td>
          </tr>
        @endforelse
      </tbody>
    </table>

    @if($reviews->hasPages())
      <div style="padding: 16px 20px; border-top: 1px solid #e2e8f0; background: #fff;">
        {{ $reviews->links() }}
      </div>
    @endif
  </div>
@endsection
