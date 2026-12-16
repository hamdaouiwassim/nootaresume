@extends('layouts.admin')

@section('title', 'Generated CVs & Resumes — Admin Backoffice')

@push('styles')
<style>
  .cv-stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
    gap: 16px;
    margin-bottom: 24px;
  }
  .cv-stat-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 18px 20px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.03);
    position: relative;
    overflow: hidden;
  }
  .cv-stat-title {
    font-size: 12.5px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: #64748b;
    margin-bottom: 6px;
  }
  .cv-stat-value {
    font-size: 26px;
    font-weight: 700;
    color: #0f172a;
    line-height: 1.1;
    margin-bottom: 4px;
  }
  .cv-stat-sub {
    font-size: 12px;
    color: #64748b;
  }
  .filter-bar {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 16px 20px;
    margin-bottom: 24px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.03);
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 12px;
    justify-content: space-between;
  }
  .filter-form {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 10px;
    flex: 1;
  }
  .filter-input {
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    padding: 8px 14px;
    font-size: 13.5px;
    color: #1e293b;
    outline: none;
    transition: border-color 0.15s ease;
    background: #fff;
  }
  .filter-input:focus {
    border-color: #2563eb;
    box-shadow: 0 0 0 2px rgba(37,99,235,0.1);
  }
  .filter-select {
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    padding: 8px 12px;
    font-size: 13.5px;
    color: #1e293b;
    background: #fff;
    outline: none;
    cursor: pointer;
  }
  .color-dot {
    display: inline-block;
    width: 14px;
    height: 14px;
    border-radius: 50%;
    vertical-align: middle;
    margin-right: 6px;
    border: 1px solid rgba(0,0,0,0.1);
    box-shadow: 0 1px 2px rgba(0,0,0,0.08);
  }
  .chip {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    background: #f1f5f9;
    color: #475569;
    padding: 2px 7px;
    border-radius: 6px;
    font-size: 11.5px;
    font-weight: 500;
  }
  .badge-tmpl {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 3px 8px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 600;
  }
  .badge-classic {
    background: #e0f2fe;
    color: #0369a1;
    border: 1px solid #bae6fd;
  }
  .badge-pro-tmpl {
    background: #fef3c7;
    color: #92400e;
    border: 1px solid #fde68a;
  }

  /* Responsive Table & Mobile Enhancements */
  .admin-table-responsive {
    width: 100%;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
  }
  .mobile-sections-hint {
    display: none;
    font-size: 11.5px;
    color: #64748b;
    margin-top: 3px;
  }
  @media (max-width: 1100px) {
    .col-dates {
      display: none !important;
    }
  }
  @media (max-width: 860px) {
    .col-color, .col-sections {
      display: none !important;
    }
    .mobile-sections-hint {
      display: block;
    }
  }
  @media (max-width: 640px) {
    .cv-stats-grid {
      grid-template-columns: 1fr 1fr;
      gap: 10px;
    }
    .filter-bar {
      padding: 12px;
    }
    .filter-form {
      flex-direction: column;
      align-items: stretch;
      width: 100%;
    }
    .filter-input, .filter-select {
      width: 100% !important;
      min-width: 100% !important;
    }
    .admin-card-head {
      flex-direction: column;
      align-items: flex-start;
      gap: 8px;
    }
    .admin-table th, .admin-table td {
      padding: 10px 12px;
      font-size: 13px;
    }
  }
  @media (max-width: 480px) {
    .cv-stats-grid {
      grid-template-columns: 1fr;
    }
  }

  /* Modal preview */
  .modal-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(15,23,42,0.6);
    backdrop-filter: blur(4px);
    z-index: 1000;
    align-items: center;
    justify-content: center;
    padding: 20px;
  }
  .modal-box {
    background: #ffffff;
    border-radius: 14px;
    width: 100%;
    max-width: 760px;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 20px 25px -5px rgba(0,0,0,0.2);
    display: flex;
    flex-direction: column;
  }
  .modal-header {
    padding: 20px 24px;
    border-bottom: 1px solid #e2e8f0;
    display: flex;
    align-items: center;
    justify-content: space-between;
    background: #f8fafc;
    border-top-left-radius: 14px;
    border-top-right-radius: 14px;
  }
  .modal-body {
    padding: 24px;
  }
</style>
@endpush

@section('content')
<div style="margin-bottom: 24px;">
  <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
    <div>
      <h1 style="font-size: 24px; font-weight: 700; color: #0f172a; margin: 0 0 4px;">Generated CVs & Resumes</h1>
      <p style="color: #64748b; margin: 0; font-size: 14px;">
        Inspect, preview, and manage all user-generated and imported resumes across the platform.
      </p>
    </div>
    <div style="display: flex; gap: 10px;">
      <a href="{{ route('admin.import.index') }}" class="btn btn-secondary btn-sm" style="display: inline-flex; align-items: center; gap: 6px;">
        <x-icon name="database-export" size="14" />
        <span>Import Legacy Dump</span>
      </a>
      <a href="{{ route('editor') }}" class="btn btn-primary btn-sm" target="_blank" style="display: inline-flex; align-items: center; gap: 6px;">
        <x-icon name="plus" size="14" />
        <span>Create New CV</span>
      </a>
    </div>
  </div>
</div>

<!-- KPI Summary Cards -->
<div class="cv-stats-grid">
  <div class="cv-stat-card">
    <div class="cv-stat-title">Total Generated CVs</div>
    <div class="cv-stat-value" style="color: #2563eb;">{{ number_format($totalResumes) }}</div>
    <div class="cv-stat-sub">Across all registered & guest accounts</div>
  </div>

  <div class="cv-stat-card">
    <div class="cv-stat-title">Pro User CVs</div>
    <div class="cv-stat-value" style="color: #d97706;">{{ number_format($proResumes) }}</div>
    <div class="cv-stat-sub">All templates unlocked</div>
  </div>

  <div class="cv-stat-card">
    <div class="cv-stat-title">Standard User CVs</div>
    <div class="cv-stat-value" style="color: #0f172a;">{{ number_format($standardResumes) }}</div>
    <div class="cv-stat-sub">Default Classic template</div>
  </div>

  <div class="cv-stat-card">
    <div class="cv-stat-title">Classic Template</div>
    <div class="cv-stat-value" style="color: #059669;">{{ number_format($classicResumes) }}</div>
    <div class="cv-stat-sub">{{ number_format($proTemplatesResumes) }} using other Pro designs</div>
  </div>
</div>

<!-- Filter Bar -->
<div class="filter-bar">
  <form action="{{ route('admin.resumes.index') }}" method="GET" class="filter-form">
    <input type="text" name="search" class="filter-input" placeholder="Search title, candidate, email..." value="{{ request('search') }}" style="min-width: 240px;">

    <select name="template" class="filter-select">
      <option value="all">All Templates</option>
      <option value="classic" {{ request('template') === 'classic' ? 'selected' : '' }}>Classic (Default)</option>
      @foreach($availableTemplates as $slug => $name)
        @if($slug !== 'classic')
          <option value="{{ $slug }}" {{ request('template') === $slug ? 'selected' : '' }}>{{ $name }} (Pro)</option>
        @endif
      @endforeach
    </select>

    <select name="plan" class="filter-select">
      <option value="">All Plans</option>
      <option value="pro" {{ request('plan') === 'pro' ? 'selected' : '' }}>PRO Users Only</option>
      <option value="standard" {{ request('plan') === 'standard' ? 'selected' : '' }}>Standard Users Only</option>
    </select>

    <select name="date" class="filter-select">
      <option value="">Any Time</option>
      <option value="today" {{ request('date') === 'today' ? 'selected' : '' }}>Created Today</option>
      <option value="this_week" {{ request('date') === 'this_week' ? 'selected' : '' }}>This Week</option>
      <option value="this_month" {{ request('date') === 'this_month' ? 'selected' : '' }}>This Month</option>
    </select>

    <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
    @if(request()->hasAny(['search', 'template', 'plan', 'date']))
      <a href="{{ route('admin.resumes.index') }}" class="btn btn-ghost btn-sm" style="color: #ef4444;">Reset</a>
    @endif
  </form>
</div>

<!-- Resumes Table -->
<div class="admin-card">
  <div class="admin-card-head">
    <h2>CV Directory ({{ $resumes->total() }} results)</h2>
    <span style="font-size: 13px; color: #64748b;">Page {{ $resumes->currentPage() }} of {{ $resumes->lastPage() }}</span>
  </div>  <div class="admin-table-responsive">
    <table class="admin-table">
      <thead>
        <tr>
          <th>CV Title & Candidate</th>
          <th>Account / Owner</th>
          <th>Template Design</th>
          <th class="col-color">Color</th>
          <th class="col-sections">Content Sections</th>
          <th class="col-dates">Last Updated</th>
          <th style="text-align: right;">Actions</th>
        </tr>
      </thead>
      <tbody>
        @forelse($resumes as $resume)
          <tr>
            <td>
              <div style="display: flex; align-items: center; gap: 10px;">
                <div style="width: 36px; height: 36px; border-radius: 8px; background: #eff6ff; display: flex; align-items: center; justify-content: center; font-size: 16px; flex-shrink: 0;">
                  📄
                </div>
                <div style="min-width: 0;">
                  <div style="font-weight: 700; color: #0f172a; font-size: 14px;">
                    {{ $resume->title ?: $resume->name ?: 'Untitled Resume' }}
                  </div>
                  <div style="font-size: 12px; color: #64748b;">
                    Candidate: <strong style="color: #334155;">{{ $resume->basicInfo?->full_name ?? ($resume->user?->name ?? 'None') }}</strong>
                    @if(!empty($resume->basicInfo?->job_title))
                      &bull; {{ $resume->basicInfo->job_title }}
                    @endif
                  </div>
                  <div class="mobile-sections-hint">
                    <span style="display: inline-block; width: 8px; height: 8px; border-radius: 50%; background-color: {{ $resume->color ?: '#3b82f6' }}; margin-right: 4px;"></span>
                    {{ $resume->experiences_count }} Exp &bull; {{ $resume->education_count }} Edu &bull; {{ $resume->skills_count }} Skills
                  </div>
                </div>
              </div>
            </td>

            <td>
              @if($resume->user)
                <div style="font-size: 13.5px; font-weight: 600; color: #1e293b;">
                  {{ $resume->user->name }}
                </div>
                <div style="font-size: 12px; color: #64748b;">
                  {{ $resume->user->email }}
                </div>
                <div style="margin-top: 4px;">
                  @if($resume->user->is_pro)
                    <span class="badge-pill badge-pro">PRO Account</span>
                  @else
                    <span class="badge-pill badge-standard">Standard</span>
                  @endif
                </div>
              @else
                <span style="color: #94a3b8; font-size: 13px;">Guest / Anonymous</span>
              @endif
            </td>

            <td>
              @if($resume->template === 'classic' || empty($resume->template))
                <span class="badge-tmpl badge-classic">Classic</span>
              @else
                <span class="badge-tmpl badge-pro-tmpl">
                  {{ ucfirst(str_replace('-', ' ', $resume->template)) }}
                  <span style="font-size: 9.5px; background: #92400e; color: #fff; padding: 1px 4px; border-radius: 3px; margin-left: 2px;">PRO</span>
                </span>
              @endif
            </td>

            <td class="col-color">
              <div style="display: flex; align-items: center; font-size: 12.5px; font-family: monospace;">
                <span class="color-dot" style="background-color: {{ $resume->color ?: '#3b82f6' }};"></span>
                {{ $resume->color ?: '#3b82f6' }}
              </div>
            </td>

            <td class="col-sections">
              <div style="display: flex; gap: 4px; flex-wrap: wrap;">
                <span class="chip" title="Work experiences">{{ $resume->experiences_count }} Exp</span>
                <span class="chip" title="Education">{{ $resume->education_count }} Edu</span>
                <span class="chip" title="Skills">{{ $resume->skills_count }} Skills</span>
                <span class="chip" title="Projects">{{ $resume->projects_count }} Proj</span>
              </div>
            </td>

            <td class="col-dates" style="color: #64748b; font-size: 12.5px; white-space: nowrap;">
              <div>{{ $resume->updated_at->diffForHumans() }}</div>
              <div style="font-size: 11px; color: #94a3b8;">{{ $resume->created_at->format('M d, Y') }}</div>
            </td>

            <td style="text-align: right; white-space: nowrap;">
              <div style="display: inline-flex; align-items: center; gap: 6px;">
                <!-- Quick Inspect Button -->
                <button type="button" class="btn btn-secondary btn-sm" onclick="inspectResume({{ $resume->id }})" title="Quick Inspect CV Details">
                  Inspect
                </button>

                <!-- Open in Builder -->
                <a href="{{ route('resumes.edit', $resume) }}" class="btn btn-ghost btn-sm" target="_blank" title="Open in Resume Editor">
                  Edit &nearr;
                </a>

                <!-- Exports Dropdown -->
                <a href="{{ route('admin.resumes.export-txt', $resume) }}" class="btn btn-ghost btn-sm" title="Download ATS Plain Text">
                  TXT
                </a>
                <a href="{{ route('admin.resumes.export-json', $resume) }}" class="btn btn-ghost btn-sm" title="Download JSON Backup">
                  JSON
                </a>

                <!-- Delete Button -->
                <form action="{{ route('admin.resumes.destroy', $resume) }}" method="POST" style="margin: 0; display: inline;" onsubmit="return confirm('Delete CV: &quot;{{ addslashes($resume->title ?: 'Untitled') }}&quot;? This cannot be undone.');">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="btn btn-ghost btn-sm" style="color: #ef4444;" title="Delete Resume">
                    &times;
                  </button>
                </form>
              </div>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="7" style="text-align: center; color: #94a3b8; padding: 36px;">
              No generated CVs found matching the criteria.
            </td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>

  @if($resumes->hasPages())
    <div style="padding: 16px 24px; border-top: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
      {{ $resumes->links() }}
    </div>
  @endif
</div>

<!-- Modal Inspect CV -->
<div id="inspectModal" class="modal-overlay" onclick="closeInspectModal(event)">
  <div class="modal-box" onclick="event.stopPropagation()">
    <div class="modal-header">
      <div>
        <h3 id="modalTitle" style="margin: 0 0 2px; font-size: 17px; font-weight: 700; color: #0f172a;">CV Preview</h3>
        <span id="modalMeta" style="font-size: 12.5px; color: #64748b;">Loading details...</span>
      </div>
      <button type="button" class="btn btn-ghost btn-sm" onclick="document.getElementById('inspectModal').style.display='none'" style="font-size: 18px; line-height: 1;">
        &times;
      </button>
    </div>
    <div id="modalContent" class="modal-body">
      <!-- Injected via javascript -->
    </div>
  </div>
</div>

@push('scripts')
<script>
  async function inspectResume(id) {
    const modal = document.getElementById('inspectModal');
    const content = document.getElementById('modalContent');
    const titleEl = document.getElementById('modalTitle');
    const metaEl = document.getElementById('modalMeta');

    modal.style.display = 'flex';
    content.innerHTML = '<div style="text-align:center;padding:40px;color:#64748b;">Loading CV information...</div>';

    try {
      const res = await fetch(`/admin/resumes/${id}`, {
        headers: { "Accept": "application/json" }
      });
      const data = await res.json();
      if (!data.success || !data.resume) {
        content.innerHTML = '<div style="color:#ef4444;padding:20px;">Could not load resume details.</div>';
        return;
      }

      const r = data.resume;
      const b = r.basic_info || {};
      const exp = r.experiences || [];
      const edu = r.education || [];
      const skills = r.skills || [];
      const projects = r.projects || [];

      titleEl.textContent = r.title || r.name || 'Untitled Resume';
      metaEl.textContent = `Template: ${r.template.toUpperCase()} • Color: ${r.color} • Owner: ${r.user ? r.user.name + ' (' + r.user.email + ')' : 'Guest'}`;

      let html = `
        <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:16px;margin-bottom:18px;">
          <div style="font-size:18px;font-weight:700;color:#0f172a;">${b.full_name || 'No Name'}</div>
          <div style="font-size:14px;color:#2563eb;font-weight:600;margin-top:2px;">${b.job_title || 'No Job Title'}</div>
          <div style="display:flex;gap:12px;flex-wrap:wrap;margin-top:8px;font-size:12.5px;color:#64748b;">
            ${b.email ? '<span>📧 ' + b.email + '</span>' : ''}
            ${b.phone ? '<span>📞 ' + b.phone + '</span>' : ''}
            ${b.location ? '<span>📍 ' + b.location + '</span>' : ''}
            ${b.website ? '<span>🌐 ' + b.website + '</span>' : ''}
          </div>
          ${b.professional_summary ? '<div style="margin-top:12px;font-size:13.5px;color:#334155;line-height:1.5;">' + b.professional_summary + '</div>' : ''}
        </div>
      `;

      if (exp.length > 0) {
        html += `<div style="font-weight:700;font-size:14px;color:#0f172a;margin-bottom:10px;">Experience (${exp.length})</div>`;
        exp.forEach(e => {
          html += `
            <div style="border-left:2px solid #cbd5e1;padding-left:12px;margin-bottom:12px;">
              <div style="font-weight:600;font-size:13.5px;color:#1e293b;">${e.position} <span style="font-weight:normal;color:#64748b;">at ${e.company}</span></div>
              <div style="font-size:12px;color:#94a3b8;">${e.startDate || ''} &mdash; ${e.is_present ? 'Present' : (e.endDate || '')}</div>
              ${e.description ? '<div style="font-size:12.5px;color:#475569;margin-top:4px;">' + e.description + '</div>' : ''}
            </div>
          `;
        });
      }

      if (edu.length > 0) {
        html += `<div style="font-weight:700;font-size:14px;color:#0f172a;margin:16px 0 10px;">Education (${edu.length})</div>`;
        edu.forEach(ed => {
          html += `
            <div style="border-left:2px solid #cbd5e1;padding-left:12px;margin-bottom:10px;">
              <div style="font-weight:600;font-size:13.5px;color:#1e293b;">${ed.degree} <span style="font-weight:normal;color:#64748b;">at ${ed.institution}</span></div>
              <div style="font-size:12px;color:#94a3b8;">${ed.start_date || ''} &mdash; ${ed.is_present ? 'Present' : (ed.end_date || '')}</div>
            </div>
          `;
        });
      }

      if (skills.length > 0) {
        html += `<div style="font-weight:700;font-size:14px;color:#0f172a;margin:16px 0 10px;">Skills (${skills.length})</div><div style="display:flex;gap:6px;flex-wrap:wrap;">`;
        skills.forEach(s => {
          html += `<span style="background:#eef2ff;color:#3730a3;border:1px solid #c7d2fe;padding:3px 9px;border-radius:999px;font-size:12px;font-weight:500;">${s.name}</span>`;
        });
        html += `</div>`;
      }

      content.innerHTML = html;
    } catch (err) {
      content.innerHTML = '<div style="color:#ef4444;padding:20px;">Error: ' + err.message + '</div>';
    }
  }

  function closeInspectModal(e) {
    document.getElementById('inspectModal').style.display = 'none';
  }
</script>
@endpush
@endsection
