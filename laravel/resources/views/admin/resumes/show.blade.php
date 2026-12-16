@extends('layouts.admin')

@section('title', ($resume->title ?: 'CV Details') . ' — Admin NootaResume')

@section('content')
  <div style="margin-bottom: 24px;">
    <a href="{{ route('admin.resumes.index') }}" style="color: #64748b; text-decoration: none; font-size: 13.5px; display: inline-flex; align-items: center; gap: 4px; margin-bottom: 8px;">
      &larr; Back to all generated CVs
    </a>
    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; flex-wrap: wrap;">
      <div>
        <h1 style="font-size: 26px; margin: 0; font-weight: 700; color: #0f172a;">{{ $resume->title ?: 'Untitled Resume' }}</h1>
        <p style="margin: 4px 0 0; color: #64748b; font-size: 14px;">
          Generated on {{ $resume->created_at->format('M d, Y \a\t H:i') }} &middot; Last updated {{ $resume->updated_at->diffForHumans() }}
        </p>
      </div>

      <div style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center;">
        <a href="{{ route('resumes.edit', $resume) }}" target="_blank" class="btn" style="background: #2563eb; color: #fff; padding: 8px 14px; border-radius: 6px; text-decoration: none; font-weight: 600; font-size: 13.5px; display: inline-flex; align-items: center; gap: 6px;">
          <x-icon name="edit-pencil" size="14" />
          Open in Editor &nearr;
        </a>
        <a href="{{ route('admin.resumes.export-txt', $resume) }}" class="btn" style="background: #f1f5f9; color: #1e293b; border: 1px solid #cbd5e1; padding: 8px 14px; border-radius: 6px; text-decoration: none; font-weight: 600; font-size: 13.5px;">
          ATS Text (.txt)
        </a>
        <a href="{{ route('admin.resumes.export-json', $resume) }}" class="btn" style="background: #f1f5f9; color: #1e293b; border: 1px solid #cbd5e1; padding: 8px 14px; border-radius: 6px; text-decoration: none; font-weight: 600; font-size: 13.5px;">
          JSON Backup
        </a>
        <form action="{{ route('admin.resumes.destroy', $resume) }}" method="POST" onsubmit="return confirm('Permanently delete this CV?');" style="margin: 0; display: inline;">
          @csrf
          @method('DELETE')
          <button type="submit" class="btn" style="background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; padding: 8px 14px; border-radius: 6px; font-weight: 600; font-size: 13.5px; cursor: pointer;">
            Delete
          </button>
        </form>
      </div>
    </div>
  </div>

  @php
    $b = $resume->basicInfo;
    $personal = $resume->data['personal'] ?? [];
    $fullName = $b?->full_name ?? ($personal['fullName'] ?? 'Not specified');
    $jobTitle = $b?->job_title ?? ($personal['jobTitle'] ?? '');
    $email = $b?->email ?? ($personal['email'] ?? '');
    $phone = $b?->phone ?? ($personal['phone'] ?? '');
    $location = $b?->location ?? ($personal['location'] ?? '');
    $website = $b?->website ?? ($personal['website'] ?? '');
    $summary = $b?->professional_summary ?? ($resume->data['summary'] ?? ($personal['summary'] ?? ''));
  @endphp

  <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 24px; width: 100%; align-items: start;">
    <!-- Main Content Column -->
    <div style="display: flex; flex-direction: column; gap: 20px;">
      <!-- Candidate Overview Card -->
      <div class="admin-card" style="padding: 24px;">
        <div style="display: flex; gap: 20px; align-items: flex-start;">
          @if(!empty($personal['photo']) || !empty($resume->photo_path))
            <img src="{{ Str::startsWith($personal['photo'] ?? $resume->photo_path, ['http://', 'https://']) ? ($personal['photo'] ?? $resume->photo_path) : asset($personal['photo'] ?? $resume->photo_path) }}" alt="{{ $fullName }}" style="width: 72px; height: 72px; border-radius: 12px; object-fit: cover; border: 1px solid #e2e8f0; flex-shrink: 0;">
          @endif
          <div style="flex: 1;">
            <div style="font-size: 20px; font-weight: 700; color: #0f172a;">{{ $fullName }}</div>
            @if($jobTitle)
              <div style="font-size: 15px; color: #2563eb; font-weight: 600; margin-top: 2px;">{{ $jobTitle }}</div>
            @endif
            <div style="display: flex; gap: 14px; flex-wrap: wrap; margin-top: 10px; font-size: 13px; color: #475569;">
              @if($email)
                <span style="display: inline-flex; align-items: center; gap: 4px;">📧 {{ $email }}</span>
              @endif
              @if($phone)
                <span style="display: inline-flex; align-items: center; gap: 4px;">📞 {{ $phone }}</span>
              @endif
              @if($location)
                <span style="display: inline-flex; align-items: center; gap: 4px;">📍 {{ $location }}</span>
              @endif
              @if($website)
                <span style="display: inline-flex; align-items: center; gap: 4px;">🌐 <a href="{{ $website }}" target="_blank" style="color: #2563eb;">{{ $website }}</a></span>
              @endif
            </div>
          </div>
        </div>

        @if($summary)
          <div style="margin-top: 20px; padding-top: 18px; border-top: 1px solid #f1f5f9;">
            <div style="font-size: 12px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px;">Professional Summary</div>
            <div style="font-size: 14px; color: #334155; line-height: 1.6; white-space: pre-wrap;">{{ $summary }}</div>
          </div>
        @endif
      </div>

      <!-- Experience Section -->
      @if($resume->experiences->isNotEmpty())
        <div class="admin-card" style="padding: 24px;">
          <h2 style="font-size: 16px; font-weight: 700; margin: 0 0 16px; color: #0f172a; text-transform: uppercase; letter-spacing: 0.5px;">
            Work Experience ({{ $resume->experiences->count() }})
          </h2>
          <div style="display: flex; flex-direction: column; gap: 16px;">
            @foreach($resume->experiences as $exp)
              <div style="border-left: 3px solid #cbd5e1; padding-left: 16px;">
                <div style="font-weight: 700; font-size: 15px; color: #1e293b;">
                  {{ $exp->position }}
                  <span style="font-weight: normal; color: #64748b;">at {{ $exp->company }}</span>
                </div>
                <div style="font-size: 12.5px; color: #94a3b8; margin: 2px 0 6px;">
                  {{ $exp->startDate }} &mdash; {{ $exp->is_present ? 'Present' : $exp->endDate }}
                  @if($exp->location) &middot; {{ $exp->location }} @endif
                </div>
                @if($exp->description)
                  <div style="font-size: 13.5px; color: #475569; line-height: 1.5; white-space: pre-wrap;">{{ $exp->description }}</div>
                @endif
              </div>
            @endforeach
          </div>
        </div>
      @endif

      <!-- Education Section -->
      @if($resume->education->isNotEmpty())
        <div class="admin-card" style="padding: 24px;">
          <h2 style="font-size: 16px; font-weight: 700; margin: 0 0 16px; color: #0f172a; text-transform: uppercase; letter-spacing: 0.5px;">
            Education ({{ $resume->education->count() }})
          </h2>
          <div style="display: flex; flex-direction: column; gap: 16px;">
            @foreach($resume->education as $edu)
              <div style="border-left: 3px solid #cbd5e1; padding-left: 16px;">
                <div style="font-weight: 700; font-size: 15px; color: #1e293b;">
                  {{ $edu->degree }}
                  <span style="font-weight: normal; color: #64748b;">at {{ $edu->institution }}</span>
                </div>
                <div style="font-size: 12.5px; color: #94a3b8; margin: 2px 0 6px;">
                  {{ $edu->start_date }} &mdash; {{ $edu->is_present ? 'Present' : $edu->end_date }}
                  @if($edu->location) &middot; {{ $edu->location }} @endif
                </div>
                @if($edu->description)
                  <div style="font-size: 13.5px; color: #475569; line-height: 1.5; white-space: pre-wrap;">{{ $edu->description }}</div>
                @endif
              </div>
            @endforeach
          </div>
        </div>
      @endif

      <!-- Skills, Projects, Languages Grid -->
      <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px;">
        @if($resume->skills->isNotEmpty())
          <div class="admin-card" style="padding: 20px;">
            <h3 style="font-size: 14px; font-weight: 700; margin: 0 0 12px; color: #0f172a; text-transform: uppercase; letter-spacing: 0.5px;">
              Skills ({{ $resume->skills->count() }})
            </h3>
            <div style="display: flex; gap: 6px; flex-wrap: wrap;">
              @foreach($resume->skills as $s)
                <span style="background: #eef2ff; color: #3730a3; border: 1px solid #c7d2fe; padding: 4px 10px; border-radius: 999px; font-size: 12.5px; font-weight: 500;">
                  {{ $s->name }}@if($s->level) <span style="opacity: 0.7;">({{ $s->level }})</span>@endif
                </span>
              @endforeach
            </div>
          </div>
        @endif

        @if($resume->languages->isNotEmpty())
          <div class="admin-card" style="padding: 20px;">
            <h3 style="font-size: 14px; font-weight: 700; margin: 0 0 12px; color: #0f172a; text-transform: uppercase; letter-spacing: 0.5px;">
              Languages ({{ $resume->languages->count() }})
            </h3>
            <div style="display: flex; gap: 6px; flex-wrap: wrap;">
              @foreach($resume->languages as $lang)
                <span style="background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0; padding: 4px 10px; border-radius: 999px; font-size: 12.5px; font-weight: 500;">
                  {{ $lang->name }}@if($lang->proficiency) <span style="opacity: 0.7;">&middot; {{ $lang->proficiency }}</span>@endif
                </span>
              @endforeach
            </div>
          </div>
        @endif
      </div>

      <!-- Raw JSON Payload Inspector (Collapsible) -->
      <details class="admin-card" style="padding: 20px;">
        <summary style="font-size: 14px; font-weight: 700; color: #0f172a; cursor: pointer; user-select: none;">
          Inspect Raw JSON Document (Front-End State)
        </summary>
        <pre style="background: #0f172a; color: #38bdf8; padding: 16px; border-radius: 8px; font-size: 12px; overflow-x: auto; margin-top: 14px; line-height: 1.5; font-family: monospace;">{{ json_encode($resume->data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
      </details>
    </div>

    <!-- Metadata Sidebar Column -->
    <div style="display: flex; flex-direction: column; gap: 20px;">
      <!-- CV Profile & Template Settings -->
      <div class="admin-card" style="padding: 20px;">
        <h3 style="font-size: 14px; font-weight: 700; margin: 0 0 16px; color: #0f172a; text-transform: uppercase; letter-spacing: 0.5px;">
          Configuration
        </h3>

        <div style="margin-bottom: 14px;">
          <div style="font-size: 12px; color: #64748b; font-weight: 600;">ACTIVE TEMPLATE</div>
          <div style="font-size: 15px; font-weight: 700; color: #0f172a; margin-top: 2px;">
            {{ ucfirst(str_replace('-', ' ', $resume->template)) }}
            @if($resume->template !== 'classic')
              <span style="font-size: 11px; background: #92400e; color: #fff; padding: 2px 6px; border-radius: 4px; margin-left: 4px;">PRO DESIGN</span>
            @else
              <span style="font-size: 11px; background: #059669; color: #fff; padding: 2px 6px; border-radius: 4px; margin-left: 4px;">STANDARD</span>
            @endif
          </div>
        </div>

        <div style="margin-bottom: 14px;">
          <div style="font-size: 12px; color: #64748b; font-weight: 600;">ACCENT COLOR</div>
          <div style="display: flex; align-items: center; gap: 8px; font-size: 14px; font-family: monospace; font-weight: 600; margin-top: 4px;">
            <span style="display: inline-block; width: 18px; height: 18px; border-radius: 4px; background: {{ $resume->color ?: '#3b82f6' }}; border: 1px solid rgba(0,0,0,0.1);"></span>
            {{ $resume->color ?: '#3b82f6' }}
          </div>
        </div>

        <div style="margin-bottom: 14px;">
          <div style="font-size: 12px; color: #64748b; font-weight: 600;">INTERNAL ID</div>
          <div style="font-size: 13.5px; color: #334155; font-family: monospace; margin-top: 2px;">#{{ $resume->id }}</div>
        </div>
      </div>

      <!-- Account / Owner Card -->
      <div class="admin-card" style="padding: 20px;">
        <h3 style="font-size: 14px; font-weight: 700; margin: 0 0 16px; color: #0f172a; text-transform: uppercase; letter-spacing: 0.5px;">
          Owner Account
        </h3>

        @if($resume->user)
          <div style="margin-bottom: 14px;">
            <div style="font-size: 12px; color: #64748b; font-weight: 600;">ACCOUNT NAME</div>
            <div style="font-size: 15px; font-weight: 700; color: #0f172a; margin-top: 2px;">{{ $resume->user->name }}</div>
          </div>

          <div style="margin-bottom: 14px;">
            <div style="font-size: 12px; color: #64748b; font-weight: 600;">ACCOUNT EMAIL</div>
            <a href="mailto:{{ $resume->user->email }}" style="font-size: 13.5px; color: #2563eb; text-decoration: none; word-break: break-all; margin-top: 2px; display: inline-block;">
              {{ $resume->user->email }}
            </a>
          </div>

          <div style="margin-bottom: 14px;">
            <div style="font-size: 12px; color: #64748b; font-weight: 600;">SUBSCRIPTION TIER</div>
            <div style="margin-top: 4px;">
              @if($resume->user->is_pro)
                <span style="background: #fef3c7; color: #92400e; border: 1px solid #fde68a; font-weight: 700; font-size: 11px; padding: 3px 8px; border-radius: 999px;">
                  PRO USER
                </span>
              @else
                <span style="background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0; font-weight: 600; font-size: 11px; padding: 3px 8px; border-radius: 999px;">
                  FREE / STANDARD
                </span>
              @endif
              @if($resume->user->is_admin)
                <span style="background: #ede9fe; color: #5b21b6; border: 1px solid #ddd6fe; font-weight: 700; font-size: 11px; padding: 3px 8px; border-radius: 999px; margin-left: 4px;">
                  ADMIN
                </span>
              @endif
            </div>
          </div>

          <div style="margin-top: 18px; padding-top: 14px; border-top: 1px solid #f1f5f9;">
            <a href="{{ route('admin.users.index', ['search' => $resume->user->email]) }}" style="color: #2563eb; text-decoration: none; font-size: 13px; font-weight: 600; display: inline-flex; align-items: center; gap: 4px;">
              View user account in admin &rarr;
            </a>
          </div>
        @else
          <div style="background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 8px; padding: 14px; text-align: center; color: #64748b; font-size: 13px;">
            Guest / Anonymous session CV (No linked registered account)
          </div>
        @endif
      </div>
    </div>
  </div>
@endsection
