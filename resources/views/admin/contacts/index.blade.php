@extends('layouts.admin')

@section('title', 'Contact Inquiries — Admin NootaResume')

@section('content')
  <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 24px;">
    <div>
      <h1 style="font-size: 26px; margin: 0 0 6px; font-weight: 700;">Contact Inquiries</h1>
      <p style="color: #64748b; margin: 0; font-size: 14.5px;">Review messages and inquiries sent by visitors and users.</p>
    </div>
  </div>

  <div class="admin-card" style="margin-bottom: 24px;">
    <div style="padding: 16px 20px; background: #ffffff; border-bottom: 1px solid #e2e8f0;">
      <form action="{{ route('admin.contacts.index') }}" method="GET" style="display: flex; gap: 12px; flex-wrap: wrap;">
        <div style="flex: 1; min-width: 240px;">
          <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by sender, email, subject, or message content..." style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 14px;">
        </div>
        <button type="submit" class="btn btn-secondary btn-sm" style="padding: 8px 14px; border: 1px solid #cbd5e1; border-radius: 6px; background: #f8fafc; font-weight: 500; cursor: pointer;">Filter</button>
        @if(request()->has('search'))
          <a href="{{ route('admin.contacts.index') }}" class="btn btn-ghost btn-sm" style="padding: 8px 12px; color: #64748b; text-decoration: none; font-size: 13px;">Reset</a>
        @endif
      </form>
    </div>

    <table class="admin-table">
      <thead>
        <tr>
          <th>Sender</th>
          <th>Subject</th>
          <th>Message Preview</th>
          <th>Date</th>
          <th style="text-align: right;">Actions</th>
        </tr>
      </thead>
      <tbody>
        @forelse($messages as $msg)
          <tr>
            <td>
              <div style="font-weight: 600; color: #0f172a;">{{ $msg->name }}</div>
              <a href="mailto:{{ $msg->email }}" style="color: #2563eb; font-size: 13px; text-decoration: none;">{{ $msg->email }}</a>
              @if($msg->user)
                <div style="margin-top: 4px;">
                  <span class="badge-pill" style="background: #e0f2fe; color: #0369a1; font-size: 11px;">Registered User</span>
                </div>
              @endif
            </td>
            <td>
              <strong style="color: #1e293b; font-size: 14px;">{{ $msg->subject ?? '(No subject)' }}</strong>
            </td>
            <td style="max-width: 320px;">
              <span style="color: #475569; font-size: 13px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; line-height: 1.4;">
                {{ $msg->message }}
              </span>
            </td>
            <td style="color: #64748b; font-size: 13px; white-space: nowrap;">
              {{ $msg->created_at->format('M d, Y') }}
              <div style="font-size: 11.5px; color: #94a3b8;">{{ $msg->created_at->format('H:i') }}</div>
            </td>
            <td style="text-align: right; white-space: nowrap;">
              <div style="display: inline-flex; gap: 6px; align-items: center;">
                <a href="{{ route('admin.contacts.show', $msg) }}" class="btn btn-sm" style="background: #f1f5f9; color: #334155; padding: 6px 12px; border-radius: 6px; text-decoration: none; font-size: 13px; font-weight: 500;">
                  Read
                </a>
                <a href="mailto:{{ $msg->email }}?subject={{ urlencode('Re: ' . ($msg->subject ?? 'Your inquiry on NootaResume')) }}" class="btn btn-sm" style="background: #eff6ff; color: #1d4ed8; padding: 6px 12px; border-radius: 6px; text-decoration: none; font-size: 13px; font-weight: 500;" title="Reply directly via email">
                  Reply
                </a>
                <form action="{{ route('admin.contacts.destroy', $msg) }}" method="POST" onsubmit="return confirm('Delete this inquiry from {{ addslashes($msg->name) }}?');" style="margin: 0;">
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
            <td colspan="5" style="text-align: center; padding: 48px; color: #64748b;">
              <div style="font-size: 24px; margin-bottom: 8px;">📬</div>
              <div style="font-weight: 500;">No contact inquiries found</div>
              <div style="font-size: 13px; margin-top: 4px;">Incoming messages through the contact form will appear here.</div>
            </td>
          </tr>
        @endforelse
      </tbody>
    </table>

    @if($messages->hasPages())
      <div style="padding: 16px 20px; border-top: 1px solid #e2e8f0; background: #fff;">
        {{ $messages->links() }}
      </div>
    @endif
  </div>
@endsection
