@extends('layouts.admin')

@section('title', 'Newsletter Subscribers — Admin HResume')

@section('content')
  <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 24px;">
    <div>
      <h1 style="font-size: 26px; margin: 0 0 6px; font-weight: 700;">Newsletter Subscribers</h1>
      <p style="color: #64748b; margin: 0; font-size: 14.5px;">Manage platform newsletter audience and export mailing lists.</p>
    </div>
    <div>
      <a href="{{ route('admin.subscribers.export') }}" class="btn" style="background: #10b981; color: #fff; padding: 10px 18px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 14px; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
        <svg viewBox="0 0 20 20" width="16" height="16" fill="currentColor"><path fill-rule="evenodd" d="M3 17a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm3.293-7.707a1 1 0 011.414 0L9 10.586V3a1 1 0 112 0v7.586l1.293-1.293a1 1 0 111.414 1.414l-3 3a1 1 0 01-1.414 0l-3-3a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
        Export Active to CSV
      </a>
    </div>
  </div>

  <div class="admin-card" style="margin-bottom: 24px;">
    <div style="padding: 16px 20px; background: #ffffff; border-bottom: 1px solid #e2e8f0;">
      <form action="{{ route('admin.subscribers.index') }}" method="GET" style="display: flex; gap: 12px; flex-wrap: wrap;">
        <div style="flex: 1; min-width: 240px;">
          <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by email address..." style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 14px;">
        </div>
        <div style="width: 170px;">
          <select name="status" style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 14px; background: #fff;">
            <option value="">All Statuses</option>
            <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active Subscribers</option>
            <option value="unsubscribed" {{ request('status') === 'unsubscribed' ? 'selected' : '' }}>Unsubscribed</option>
          </select>
        </div>
        <button type="submit" class="btn btn-secondary btn-sm" style="padding: 8px 14px; border: 1px solid #cbd5e1; border-radius: 6px; background: #f8fafc; font-weight: 500; cursor: pointer;">Filter</button>
        @if(request()->hasAny(['search', 'status']))
          <a href="{{ route('admin.subscribers.index') }}" class="btn btn-ghost btn-sm" style="padding: 8px 12px; color: #64748b; text-decoration: none; font-size: 13px;">Reset</a>
        @endif
      </form>
    </div>

    <table class="admin-table">
      <thead>
        <tr>
          <th>Email</th>
          <th>Status</th>
          <th>Subscribed At</th>
          <th>Unsubscribed At</th>
          <th style="text-align: right;">Actions</th>
        </tr>
      </thead>
      <tbody>
        @forelse($subscribers as $sub)
          <tr>
            <td>
              <div style="font-weight: 600; color: #0f172a;">{{ $sub->email }}</div>
            </td>
            <td>
              @if($sub->is_active)
                <span class="badge-pill" style="background: #dcfce7; color: #15803d; font-weight: 600;">Active</span>
              @else
                <span class="badge-pill" style="background: #fee2e2; color: #b91c1c;">Unsubscribed</span>
              @endif
            </td>
            <td style="color: #64748b; font-size: 13px;">
              {{ $sub->created_at ? $sub->created_at->format('M d, Y H:i') : '—' }}
            </td>
            <td style="color: #64748b; font-size: 13px;">
              {{ $sub->unsubscribed_at ? $sub->unsubscribed_at->format('M d, Y H:i') : '—' }}
            </td>
            <td style="text-align: right; white-space: nowrap;">
              <div style="display: inline-flex; gap: 8px; align-items: center;">
                <form action="{{ route('admin.subscribers.toggle-active', $sub) }}" method="POST" style="margin: 0;">
                  @csrf
                  @method('PATCH')
                  @if($sub->is_active)
                    <button type="submit" class="btn btn-sm" style="background: #fef3c7; color: #b45309; border: 1px solid #fde68a; padding: 6px 12px; border-radius: 6px; cursor: pointer; font-size: 12.5px;" title="Unsubscribe this user">
                      Unsubscribe
                    </button>
                  @else
                    <button type="submit" class="btn btn-sm" style="background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; padding: 6px 12px; border-radius: 6px; cursor: pointer; font-size: 12.5px; font-weight: 600;" title="Reactivate subscription">
                      Reactivate
                    </button>
                  @endif
                </form>

                <form action="{{ route('admin.subscribers.destroy', $sub) }}" method="POST" onsubmit="return confirm('Remove subscriber {{ addslashes($sub->email) }}?');" style="margin: 0;">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="btn btn-sm" style="background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; padding: 6px 10px; border-radius: 6px; cursor: pointer; font-size: 12.5px;">
                    Remove
                  </button>
                </form>
              </div>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="5" style="text-align: center; padding: 48px; color: #64748b;">
              <div style="font-size: 24px; margin-bottom: 8px;">📧</div>
              <div style="font-weight: 500;">No newsletter subscribers yet</div>
              <div style="font-size: 13px; margin-top: 4px;">Users subscribing via footer/blog will be listed here.</div>
            </td>
          </tr>
        @endforelse
      </tbody>
    </table>

    @if($subscribers->hasPages())
      <div style="padding: 16px 20px; border-top: 1px solid #e2e8f0; background: #fff;">
        {{ $subscribers->links() }}
      </div>
    @endif
  </div>
@endsection
