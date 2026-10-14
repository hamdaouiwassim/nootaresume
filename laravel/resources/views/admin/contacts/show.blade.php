@extends('layouts.admin')

@section('title', 'Inquiry from ' . $contact->name . ' — Admin HResume')

@section('content')
  <div style="margin-bottom: 24px;">
    <a href="{{ route('admin.contacts.index') }}" style="color: #64748b; text-decoration: none; font-size: 13.5px; display: inline-flex; align-items: center; gap: 4px; margin-bottom: 8px;">
      &larr; Back to all inquiries
    </a>
    <h1 style="font-size: 26px; margin: 0; font-weight: 700;">Inquiry Details</h1>
  </div>

  <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 24px; width: 100%;">
    <!-- Message Card -->
    <div class="admin-card">
      <div style="padding: 24px; border-bottom: 1px solid #e2e8f0;">
        <div style="font-size: 13px; color: #64748b; margin-bottom: 4px;">Subject</div>
        <h2 style="font-size: 20px; margin: 0; font-weight: 700; color: #0f172a;">{{ $contact->subject ?? '(No subject)' }}</h2>
      </div>

      <div style="padding: 24px;">
        <div style="font-size: 13px; color: #64748b; margin-bottom: 8px;">Message Content</div>
        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 20px; font-size: 15px; line-height: 1.7; color: #1e293b; white-space: pre-wrap; font-family: inherit;">{{ $contact->message }}</div>
      </div>

      <div style="padding: 16px 24px; border-top: 1px solid #e2e8f0; background: #fafafa; display: flex; justify-content: space-between; align-items: center;">
        <a href="mailto:{{ $contact->email }}?subject={{ urlencode('Re: ' . ($contact->subject ?? 'Your inquiry on HResume')) }}" class="btn btn-primary" style="background: #2563eb; color: #fff; padding: 10px 20px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 14px; display: inline-flex; align-items: center; gap: 6px;">
          <svg viewBox="0 0 20 20" width="16" height="16" fill="currentColor"><path d="M2.003 5.884L10 9.882l7.997-3.998A2 2 0 0016 4H4a2 2 0 00-1.997 1.884z"/><path d="M18 8.118l-8 4-8-4V14a2 2 0 002 2h12a2 2 0 002-2V8.118z"/></svg>
          Reply via Email
        </a>

        <form action="{{ route('admin.contacts.destroy', $contact) }}" method="POST" onsubmit="return confirm('Delete this message permanently?');" style="margin: 0;">
          @csrf
          @method('DELETE')
          <button type="submit" class="btn" style="background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; padding: 10px 18px; border-radius: 8px; font-weight: 600; cursor: pointer;">
            Delete Inquiry
          </button>
        </form>
      </div>
    </div>

    <!-- Sender Details Sidebar -->
    <div>
      <div class="admin-card" style="padding: 20px; margin-bottom: 20px;">
        <h3 style="font-size: 15px; font-weight: 700; margin: 0 0 16px; color: #0f172a; text-transform: uppercase; letter-spacing: 0.5px;">Sender Info</h3>
        
        <div style="margin-bottom: 14px;">
          <div style="font-size: 12px; color: #64748b; font-weight: 600;">NAME</div>
          <div style="font-size: 15px; font-weight: 600; color: #0f172a; margin-top: 2px;">{{ $contact->name }}</div>
        </div>

        <div style="margin-bottom: 14px;">
          <div style="font-size: 12px; color: #64748b; font-weight: 600;">EMAIL</div>
          <a href="mailto:{{ $contact->email }}" style="font-size: 14px; color: #2563eb; text-decoration: none; word-break: break-all; margin-top: 2px; display: inline-block;">{{ $contact->email }}</a>
        </div>

        <div style="margin-bottom: 14px;">
          <div style="font-size: 12px; color: #64748b; font-weight: 600;">RECEIVED AT</div>
          <div style="font-size: 13.5px; color: #334155; margin-top: 2px;">{{ $contact->created_at->format('M d, Y \a\t H:i:s') }}</div>
          <div style="font-size: 12px; color: #94a3b8;">{{ $contact->created_at->diffForHumans() }}</div>
        </div>

        <div>
          <div style="font-size: 12px; color: #64748b; font-weight: 600;">ACCOUNT STATUS</div>
          <div style="margin-top: 4px;">
            @if($contact->user)
              <span class="badge-pill" style="background: #e0f2fe; color: #0369a1;">Registered Account (#{{ $contact->user->id }})</span>
            @else
              <span class="badge-pill" style="background: #f1f5f9; color: #475569;">Guest Visitor</span>
            @endif
          </div>
        </div>
      </div>
    </div>
  </div>
@endsection
