@extends('layouts.admin')

@section('title', 'Admin Dashboard Overview — HResume')

@push('styles')
  <style>
    .kpi-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
      gap: 16px;
      margin-bottom: 28px;
    }
    .kpi-card {
      background: #ffffff;
      border: 1px solid #e2e8f0;
      border-radius: 12px;
      padding: 20px;
      text-decoration: none;
      color: inherit;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      position: relative;
      overflow: hidden;
      box-shadow: 0 1px 3px rgba(0,0,0,0.03);
      transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
    }
    .kpi-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 16px rgba(0,0,0,0.06);
      border-color: #cbd5e1;
    }
    .kpi-head {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 12px;
    }
    .kpi-title {
      font-size: 13px;
      font-weight: 600;
      color: #64748b;
      text-transform: uppercase;
      letter-spacing: 0.04em;
    }
    .kpi-icon-box {
      width: 36px;
      height: 36px;
      border-radius: 8px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 17px;
    }
    .kpi-value {
      font-size: 28px;
      font-weight: 700;
      color: #0f172a;
      line-height: 1.1;
      margin-bottom: 4px;
    }
    .kpi-sub {
      font-size: 12.5px;
      color: #64748b;
      display: flex;
      align-items: center;
      gap: 4px;
    }
    .welcome-hero {
      background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
      border-radius: 14px;
      padding: 28px 32px;
      color: #ffffff;
      margin-bottom: 24px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 20px;
      box-shadow: 0 4px 20px rgba(15,23,42,0.15);
      position: relative;
      overflow: hidden;
    }
    .welcome-hero::after {
      content: "";
      position: absolute;
      top: -50px;
      right: -50px;
      width: 220px;
      height: 220px;
      background: radial-gradient(circle, rgba(59,130,246,0.18) 0%, rgba(59,130,246,0) 70%);
      pointer-events: none;
    }
    .quick-actions {
      display: flex;
      gap: 10px;
      flex-wrap: wrap;
    }
    .quick-btn {
      background: rgba(255,255,255,0.1);
      color: #ffffff;
      border: 1px solid rgba(255,255,255,0.15);
      padding: 9px 16px;
      border-radius: 8px;
      text-decoration: none;
      font-size: 13px;
      font-weight: 500;
      display: inline-flex;
      align-items: center;
      gap: 6px;
      transition: all 0.15s ease;
      backdrop-filter: blur(4px);
    }
    .quick-btn:hover {
      background: #ffffff;
      color: #0f172a;
      border-color: #ffffff;
      transform: translateY(-1px);
    }
    .dashboard-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(420px, 1fr));
      gap: 24px;
    }
    .avatar-initial {
      width: 32px;
      height: 32px;
      border-radius: 999px;
      background: #e2e8f0;
      color: #334155;
      font-weight: 700;
      font-size: 13px;
      display: flex;
      align-items: center;
      justify-content: center;
      text-transform: uppercase;
      flex-shrink: 0;
    }
  </style>
@endpush

@section('content')
  <!-- Welcome Hero -->
  <div class="welcome-hero">
    <div>
      <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 8px;">
        <span style="display: inline-block; width: 8px; height: 8px; border-radius: 50%; background: #10b981; box-shadow: 0 0 8px #10b981;"></span>
        <span style="font-size: 12.5px; color: #94a3b8; font-weight: 500; text-transform: uppercase; letter-spacing: 0.05em;">Administration Center</span>
      </div>
      <h1 style="font-size: 24px; margin: 0 0 6px; font-weight: 700; color: #fff;">Welcome back, {{ auth()->user()->name }}</h1>
      <p style="color: #94a3b8; margin: 0; font-size: 14px;">Here is the platform snapshot for {{ now()->format('l, F j, Y') }}.</p>
    </div>

    <!-- Quick Action Launchers -->
    <div class="quick-actions">
      <a href="{{ route('admin.blog.create') }}" class="quick-btn" style="background: #2563eb; border-color: #3b82f6;">
        <svg viewBox="0 0 20 20" width="15" height="15" fill="currentColor"><path d="M10 4a1 1 0 011 1v4h4a1 1 0 110 2h-4v4a1 1 0 11-2 0v-4H5a1 1 0 110-2h4V5a1 1 0 011-1z"/></svg>
        Write Post
      </a>
      <a href="{{ route('admin.contacts.index') }}" class="quick-btn">
        <svg viewBox="0 0 20 20" width="15" height="15" fill="currentColor"><path d="M2.003 5.884L10 9.882l7.997-3.998A2 2 0 0016 4H4a2 2 0 00-1.997 1.884z"/><path d="M18 8.118l-8 4-8-4V14a2 2 0 002 2h12a2 2 0 002-2V8.118z"/></svg>
        Inquiries ({{ $stats['total_contacts'] }})
      </a>
      <a href="{{ route('admin.reviews.index') }}" class="quick-btn">
        <svg viewBox="0 0 20 20" width="15" height="15" fill="currentColor"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
        Reviews
      </a>
      <a href="{{ route('admin.subscribers.export') }}" class="quick-btn" title="Export subscriber mailing list">
        <svg viewBox="0 0 20 20" width="15" height="15" fill="currentColor"><path fill-rule="evenodd" d="M3 17a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm3.293-7.707a1 1 0 011.414 0L9 10.586V3a1 1 0 112 0v7.586l1.293-1.293a1 1 0 111.414 1.414l-3 3a1 1 0 01-1.414 0l-3-3a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
        Export CSV
      </a>
    </div>
  </div>

  <!-- KPI Metrics Grid -->
  <div class="kpi-grid">
    <!-- Users -->
    <a href="{{ route('admin.users.index') }}" class="kpi-card">
      <div class="kpi-head">
        <span class="kpi-title">Total Users</span>
        <div class="kpi-icon-box" style="background: #eff6ff; color: #2563eb;">👥</div>
      </div>
      <div>
        <div class="kpi-value">{{ number_format($stats['total_users']) }}</div>
        <div class="kpi-sub">
          <span style="color: #d97706; font-weight: 600;">{{ number_format($stats['pro_users']) }} Pro</span> &bull; 
          <span>{{ number_format($stats['total_users'] - $stats['pro_users']) }} standard</span>
        </div>
      </div>
    </a>

    <!-- Resumes -->
    <div class="kpi-card">
      <div class="kpi-head">
        <span class="kpi-title">Resumes Created</span>
        <div class="kpi-icon-box" style="background: #eef2ff; color: #4f46e5;">📄</div>
      </div>
      <div>
        <div class="kpi-value" style="color: #4f46e5;">{{ number_format($stats['total_resumes']) }}</div>
        <div class="kpi-sub">
          <span>{{ number_format($stats['total_templates']) }} templates installed</span>
        </div>
      </div>
    </div>

    <!-- Blog Posts -->
    <a href="{{ route('admin.blog.index') }}" class="kpi-card">
      <div class="kpi-head">
        <span class="kpi-title">Blog Articles</span>
        <div class="kpi-icon-box" style="background: #f0fdf4; color: #16a34a;">✍️</div>
      </div>
      <div>
        <div class="kpi-value" style="color: #16a34a;">{{ number_format($stats['total_posts']) }}</div>
        <div class="kpi-sub">
          <span style="color: #15803d; font-weight: 600;">{{ $stats['published_posts'] }} live</span> &bull;
          <span>{{ $stats['total_posts'] - $stats['published_posts'] }} drafts</span>
        </div>
      </div>
    </a>

    <!-- Inquiries -->
    <a href="{{ route('admin.contacts.index') }}" class="kpi-card">
      <div class="kpi-head">
        <span class="kpi-title">Inquiries</span>
        <div class="kpi-icon-box" style="background: #faf5ff; color: #9333ea;">📬</div>
      </div>
      <div>
        <div class="kpi-value" style="color: #9333ea;">{{ number_format($stats['total_contacts']) }}</div>
        <div class="kpi-sub">
          <span>Contact form submissions</span>
        </div>
      </div>
    </a>

    <!-- Reviews -->
    <a href="{{ route('admin.reviews.index') }}" class="kpi-card">
      <div class="kpi-head">
        <span class="kpi-title">Reviews</span>
        <div class="kpi-icon-box" style="background: #fefce8; color: #ca8a04;">⭐</div>
      </div>
      <div>
        <div class="kpi-value" style="color: #ca8a04;">{{ number_format($stats['total_reviews']) }}</div>
        <div class="kpi-sub">
          <span style="color: #15803d; font-weight: 600;">{{ $stats['approved_reviews'] }} public</span> on home
        </div>
      </div>
    </a>

    <!-- Newsletter -->
    <a href="{{ route('admin.subscribers.index') }}" class="kpi-card">
      <div class="kpi-head">
        <span class="kpi-title">Subscribers</span>
        <div class="kpi-icon-box" style="background: #ecfdf5; color: #059669;">✉️</div>
      </div>
      <div>
        <div class="kpi-value" style="color: #059669;">{{ number_format($stats['total_subscribers']) }}</div>
        <div class="kpi-sub">
          <span style="color: #15803d; font-weight: 600;">{{ $stats['active_subscribers'] }} active</span> recipients
        </div>
      </div>
    </a>
  </div>

  <!-- Activity & Data Grid -->
  <div class="dashboard-grid">
    <!-- Recent Signups -->
    <div class="admin-card">
      <div class="admin-card-head">
        <h2 style="display: flex; align-items: center; gap: 8px;">
          <span>Recent Signups</span>
        </h2>
        <a href="{{ route('admin.users.index') }}" class="btn btn-ghost btn-sm">All Users &rarr;</a>
      </div>
      <table class="admin-table">
        <thead>
          <tr>
            <th>User</th>
            <th>Role</th>
            <th style="text-align: right;">Joined</th>
          </tr>
        </thead>
        <tbody>
          @forelse($latestUsers as $u)
            <tr>
              <td>
                <div style="display: flex; align-items: center; gap: 10px;">
                  <div class="avatar-initial">{{ substr($u->name, 0, 1) }}</div>
                  <div style="min-width: 0;">
                    <div style="font-weight: 600; color: #0f172a; font-size: 13.5px;">{{ $u->name }}</div>
                    <div style="color: #64748b; font-size: 12px;">{{ $u->email }}</div>
                  </div>
                </div>
              </td>
              <td>
                @if($u->is_admin)
                  <span class="badge-pill badge-admin-role">Admin</span>
                @elseif($u->is_pro)
                  <span class="badge-pill badge-pro">Pro</span>
                @else
                  <span class="badge-pill badge-standard">Standard</span>
                @endif
              </td>
              <td style="color: #64748b; font-size: 12.5px; text-align: right; white-space: nowrap;">
                {{ $u->created_at->diffForHumans() }}
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="3" style="text-align: center; color: #94a3b8; padding: 24px;">No users found.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <!-- Latest Resumes -->
    <div class="admin-card">
      <div class="admin-card-head">
        <h2>Latest Resumes</h2>
        <span style="font-size: 13px; color: #64748b;">Recent activity</span>
      </div>
      <table class="admin-table">
        <thead>
          <tr>
            <th>Title</th>
            <th>Owner</th>
            <th>Template</th>
          </tr>
        </thead>
        <tbody>
          @forelse($latestResumes as $r)
            <tr>
              <td>
                <div style="font-weight: 600; color: #0f172a; font-size: 13.5px;">{{ $r->title ?: $r->name }}</div>
                <div style="color: #64748b; font-size: 11.5px;">Updated {{ $r->updated_at->diffForHumans() }}</div>
              </td>
              <td>
                <div style="font-size: 13px; color: #334155;">{{ $r->user?->name ?? 'Guest/None' }}</div>
              </td>
              <td>
                <span class="badge-pill badge-standard" style="text-transform: capitalize;">{{ $r->templateModel?->name ?? $r->template ?? 'Classic' }}</span>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="3" style="text-align: center; color: #94a3b8; padding: 24px;">No resumes yet.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <!-- Recent Inquiries -->
    <div class="admin-card">
      <div class="admin-card-head">
        <h2>Recent Inquiries</h2>
        <a href="{{ route('admin.contacts.index') }}" class="btn btn-ghost btn-sm">All Inquiries &rarr;</a>
      </div>
      <table class="admin-table">
        <thead>
          <tr>
            <th>Sender</th>
            <th>Subject</th>
            <th style="text-align: right;">Action</th>
          </tr>
        </thead>
        <tbody>
          @forelse($latestInquiries as $inq)
            <tr>
              <td>
                <div style="font-weight: 600; font-size: 13.5px; color: #0f172a;">{{ $inq->name }}</div>
                <div style="color: #64748b; font-size: 12px;">{{ $inq->email }}</div>
              </td>
              <td>
                <div style="font-size: 13px; font-weight: 500; color: #334155; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 200px;">
                  {{ $inq->subject ?? '(No subject)' }}
                </div>
                <div style="color: #94a3b8; font-size: 11.5px;">{{ $inq->created_at->diffForHumans() }}</div>
              </td>
              <td style="text-align: right; white-space: nowrap;">
                <a href="{{ route('admin.contacts.show', $inq) }}" class="btn btn-sm" style="background: #f1f5f9; color: #334155; padding: 5px 10px; border-radius: 6px; text-decoration: none; font-size: 12px; font-weight: 500;">
                  Read
                </a>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="3" style="text-align: center; color: #94a3b8; padding: 24px;">No inquiries received yet.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <!-- Recent Reviews -->
    <div class="admin-card">
      <div class="admin-card-head">
        <h2>Recent Reviews</h2>
        <a href="{{ route('admin.reviews.index') }}" class="btn btn-ghost btn-sm">Moderate Reviews &rarr;</a>
      </div>
      <table class="admin-table">
        <thead>
          <tr>
            <th>Reviewer</th>
            <th>Rating & Feedback</th>
            <th style="text-align: right;">Status</th>
          </tr>
        </thead>
        <tbody>
          @forelse($latestReviews as $rev)
            <tr>
              <td>
                <div style="font-weight: 600; font-size: 13.5px; color: #0f172a;">{{ $rev->user?->name ?? 'User' }}</div>
                <div style="color: #64748b; font-size: 11.5px;">{{ $rev->created_at->diffForHumans() }}</div>
              </td>
              <td>
                <div style="color: #eab308; font-size: 12px;">{{ str_repeat('★', $rev->rating) }}</div>
                <div style="font-size: 12.5px; color: #475569; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 220px;">
                  {{ $rev->title ?: $rev->comment }}
                </div>
              </td>
              <td style="text-align: right;">
                @if($rev->is_public)
                  <span class="badge-pill" style="background: #dcfce7; color: #15803d; font-size: 11px;">Public</span>
                @else
                  <span class="badge-pill" style="background: #f1f5f9; color: #64748b; font-size: 11px;">Hidden</span>
                @endif
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="3" style="text-align: center; color: #94a3b8; padding: 24px;">No user reviews yet.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
