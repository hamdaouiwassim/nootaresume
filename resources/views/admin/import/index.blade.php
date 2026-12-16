@extends('layouts.admin')

@section('title', 'Legacy Database Import — Admin Backoffice')

@push('styles')
<style>
  .import-grid {
    display: grid;
    grid-template-columns: 1fr 340px;
    gap: 24px;
    align-items: start;
  }
  @media (max-width: 1024px) {
    .import-grid {
      grid-template-columns: 1fr;
    }
  }
  .import-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.03);
    margin-bottom: 24px;
    overflow: hidden;
  }
  .import-card-header {
    padding: 18px 24px;
    border-bottom: 1px solid #f1f5f9;
    background: #f8fafc;
    display: flex;
    align-items: center;
    justify-content: space-between;
  }
  .import-card-title {
    font-size: 15px;
    font-weight: 700;
    color: #0f172a;
    display: flex;
    align-items: center;
    gap: 8px;
    margin: 0;
  }
  .import-card-body {
    padding: 24px;
  }
  .file-dropzone {
    border: 2px dashed #cbd5e1;
    border-radius: 10px;
    padding: 32px 20px;
    text-align: center;
    background: #f8fafc;
    cursor: pointer;
    transition: all 0.2s ease;
    position: relative;
  }
  .file-dropzone:hover, .file-dropzone.is-dragover {
    border-color: #3b82f6;
    background: #eff6ff;
  }
  .detected-file-card {
    border: 1.5px solid #e2e8f0;
    border-radius: 10px;
    padding: 16px;
    margin-bottom: 12px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    background: #ffffff;
    transition: all 0.15s ease;
    cursor: pointer;
  }
  .detected-file-card:hover {
    border-color: #93c5fd;
    background: #f8fafc;
  }
  .detected-file-card.is-selected {
    border-color: #2563eb;
    background: #eff6ff;
    box-shadow: 0 0 0 1px #2563eb;
  }
  .mode-option-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 12px;
    margin-top: 8px;
  }
  .mode-card {
    border: 1.5px solid #e2e8f0;
    border-radius: 10px;
    padding: 14px;
    cursor: pointer;
    transition: all 0.15s ease;
    background: #ffffff;
  }
  .mode-card:hover {
    border-color: #cbd5e1;
  }
  .mode-card input[type="radio"]:checked + .mode-card-content,
  .mode-card.is-active {
    border-color: #2563eb;
    background: #f8fafc;
  }
  .tables-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(210px, 1fr));
    gap: 10px;
    margin-top: 10px;
  }
  .table-toggle-item {
    display: flex;
    align-items: center;
    gap: 10px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 10px 14px;
    font-size: 13.5px;
    font-weight: 500;
    cursor: pointer;
  }
  .table-toggle-item:hover {
    background: #f1f5f9;
  }
  .tag-badge {
    display: inline-flex;
    align-items: center;
    padding: 2px 8px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 600;
  }
  .tag-blue { background: #dbeafe; color: #1e40af; }
  .tag-green { background: #d1fae5; color: #065f46; }
  .tag-red { background: #fee2e2; color: #991b1b; }
  .tag-amber { background: #fef3c7; color: #92400e; }
  .tag-gray { background: #f1f5f9; color: #475569; }

  .analysis-report {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 20px;
    margin-top: 20px;
    display: none;
  }
</style>
@endpush

@section('content')
<div style="margin-bottom: 24px;">
  <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
    <div>
      <h1 style="font-size: 24px; font-weight: 700; color: #0f172a; margin: 0 0 4px;">Legacy Database Import</h1>
      <p style="color: #64748b; margin: 0; font-size: 14px;">
        Import adequate data from old website SQL dumps (e.g. <code>nootaresume_db_2026-10-10_120849.sql</code>) into NootaResume v2. Extra and obsolete structures are cleanly eliminated.
      </p>
    </div>
    <div>
      <a href="{{ route('admin.dashboard') }}" class="btn btn-secondary btn-sm">
        &larr; Back to Dashboard
      </a>
    </div>
  </div>
</div>

@if(session('import_stats'))
  @php $s = session('import_stats'); @endphp
  <div class="import-card" style="border-left: 4px solid #10b981; margin-bottom: 24px;">
    <div class="import-card-header" style="background: #ecfdf5;">
      <h3 class="import-card-title" style="color: #065f46;">
        <x-icon name="check-circle" size="18" />
        Import Execution Complete
      </h3>
      <span class="tag-badge tag-green">Mode: {{ strtoupper($s['mode'] ?? 'UPSERT') }}</span>
    </div>
    <div class="import-card-body">
      <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; margin-bottom: 20px;">
        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px; text-align: center;">
          <div style="font-size: 11px; text-transform: uppercase; color: #64748b; font-weight: 600;">Total Inserted</div>
          <div style="font-size: 24px; font-weight: 700; color: #10b981;">{{ number_format($s['total_inserted'] ?? 0) }}</div>
        </div>
        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px; text-align: center;">
          <div style="font-size: 11px; text-transform: uppercase; color: #64748b; font-weight: 600;">Total Updated</div>
          <div style="font-size: 24px; font-weight: 700; color: #2563eb;">{{ number_format($s['total_updated'] ?? 0) }}</div>
        </div>
        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px; text-align: center;">
          <div style="font-size: 11px; text-transform: uppercase; color: #64748b; font-weight: 600;">Total Skipped</div>
          <div style="font-size: 24px; font-weight: 700; color: #64748b;">{{ number_format($s['total_skipped'] ?? 0) }}</div>
        </div>
        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px; text-align: center;">
          <div style="font-size: 11px; text-transform: uppercase; color: #64748b; font-weight: 600;">Resumes Reconstructed</div>
          <div style="font-size: 24px; font-weight: 700; color: #8b5cf6;">{{ number_format($s['resumes_reconstructed'] ?? 0) }}</div>
        </div>
      </div>

      @if(!empty($s['eliminated_tables']))
        <div style="background: #fffbeb; border: 1px solid #fef3c7; border-radius: 8px; padding: 14px; margin-bottom: 16px;">
          <strong style="color: #92400e; font-size: 13.5px;">Extra Obsolete Data Eliminated:</strong>
          <ul style="margin: 6px 0 0 18px; color: #78350f; font-size: 13px;">
            @foreach($s['eliminated_tables'] as $et)
              <li>Table <code>{{ $et['table'] }}</code> ({{ $et['rows_eliminated'] }} records eliminated from old site).</li>
            @endforeach
            @if(!empty($s['eliminated_columns_count']))
              <li>{{ number_format($s['eliminated_columns_count']) }} obsolete column values removed (recruiter fields, stripe/paddle IDs, AI limits, bans).</li>
            @endif
          </ul>
        </div>
      @endif

      <div style="display: flex; gap: 10px; flex-wrap: wrap;">
        <a href="{{ route('admin.users.index') }}" class="btn btn-secondary btn-sm">View Users Directory &rarr;</a>
        <a href="{{ route('resumes.index') }}" class="btn btn-secondary btn-sm" target="_blank">View My Resumes &rarr;</a>
        <a href="{{ route('admin.blog.index') }}" class="btn btn-secondary btn-sm">View Blog Posts &rarr;</a>
      </div>
    </div>
  </div>
@endif

<form id="importForm" action="{{ route('admin.import.process') }}" method="POST" enctype="multipart/form-data">
  @csrf

  <div class="import-grid">
    <div>
      <!-- Step 1: Select SQL Source -->
      <div class="import-card">
        <div class="import-card-header">
          <h2 class="import-card-title">
            <span style="display: inline-flex; align-items: center; justify-content: center; width: 22px; height: 22px; border-radius: 50%; background: #2563eb; color: #fff; font-size: 12px;">1</span>
            Select Legacy Database Dump (.sql)
          </h2>
          <span style="font-size: 12px; color: #64748b;">Supports MySQL / MariaDB dumps</span>
        </div>
        <div class="import-card-body">

          @if(!empty($detectedFiles))
            <label style="display: block; font-size: 13.5px; font-weight: 600; color: #334155; margin-bottom: 10px;">
              Detected Backup Files in Project:
            </label>
            <div style="margin-bottom: 18px;">
              @foreach($detectedFiles as $df)
                <div class="detected-file-card {{ $df['is_recommended'] ? 'is-selected' : '' }}" onclick="selectServerFile(this, '{{ addslashes($df['path']) }}')">
                  <div style="display: flex; align-items: center; gap: 12px;">
                    <input type="radio" name="server_file" value="{{ $df['path'] }}" {{ $df['is_recommended'] ? 'checked' : '' }} id="file_{{ md5($df['path']) }}">
                    <div>
                      <div style="font-weight: 600; font-size: 14px; color: #0f172a;">
                        {{ $df['filename'] }}
                        @if($df['is_recommended'])
                          <span class="tag-badge tag-green" style="margin-left: 6px;">Recommended Match</span>
                        @endif
                      </div>
                      <div style="font-size: 12px; color: #64748b; margin-top: 2px;">
                        Path: <span style="font-family: monospace;">{{ $df['path'] }}</span>
                      </div>
                    </div>
                  </div>
                  <div style="text-align: right; flex-shrink: 0;">
                    <span class="tag-badge tag-blue">{{ $df['size'] }}</span>
                  </div>
                </div>
              @endforeach
            </div>
            <div style="text-align: center; color: #94a3b8; font-size: 12px; margin: 12px 0;">— OR UPLOAD AN ALTERNATIVE FILE —</div>
          @endif

          <label style="display: block; font-size: 13.5px; font-weight: 600; color: #334155; margin-bottom: 8px;">
            Upload .SQL File from Computer:
          </label>
          <div class="file-dropzone" id="dropzone" onclick="document.getElementById('sqlFileInput').click()">
            <x-icon name="upload" size="40" style="color: #94a3b8; margin: 0 auto 10px; display: block;" />
            <div style="font-weight: 600; font-size: 14px; color: #1e293b;">Click to upload or drag & drop SQL backup</div>
            <div style="font-size: 12px; color: #64748b; margin-top: 4px;">Supports .sql files up to 30 MB</div>
            <div id="selectedFileName" style="display: none; margin-top: 10px; font-size: 13px; font-weight: 600; color: #2563eb;"></div>
            <input type="file" id="sqlFileInput" name="sql_file" accept=".sql" style="display: none;" onchange="handleFileSelect(this)">
          </div>

        </div>
      </div>

      <!-- Step 2: Configuration & Target Tables -->
      <div class="import-card">
        <div class="import-card-header">
          <h2 class="import-card-title">
            <span style="display: inline-flex; align-items: center; justify-content: center; width: 22px; height: 22px; border-radius: 50%; background: #2563eb; color: #fff; font-size: 12px;">2</span>
            Import Settings & Mode
          </h2>
        </div>
        <div class="import-card-body">

          <label style="display: block; font-size: 13.5px; font-weight: 600; color: #334155; margin-bottom: 8px;">
            Choose Import Strategy:
          </label>
          <div class="mode-option-grid">
            <label class="mode-card is-active" onclick="selectMode(this)">
              <div style="display: flex; align-items: flex-start; gap: 8px;">
                <input type="radio" name="mode" value="upsert" checked style="margin-top: 3px;">
                <div>
                  <strong style="font-size: 13.5px; color: #0f172a; display: block;">Upsert / Merge</strong>
                  <span style="font-size: 12px; color: #64748b;">Updates matching IDs/emails, inserts new records. Recommended & safest.</span>
                </div>
              </div>
            </label>

            <label class="mode-card" onclick="selectMode(this)">
              <div style="display: flex; align-items: flex-start; gap: 8px;">
                <input type="radio" name="mode" value="skip" style="margin-top: 3px;">
                <div>
                  <strong style="font-size: 13.5px; color: #0f172a; display: block;">Skip Existing</strong>
                  <span style="font-size: 12px; color: #64748b;">Leaves current database untouched; only adds newly seen records.</span>
                </div>
              </div>
            </label>

            <label class="mode-card" onclick="selectMode(this)">
              <div style="display: flex; align-items: flex-start; gap: 8px;">
                <input type="radio" name="mode" value="clean" style="margin-top: 3px;">
                <div>
                  <strong style="font-size: 13.5px; color: #991b1b; display: block;">Clean Slate</strong>
                  <span style="font-size: 12px; color: #64748b;">Cleans existing data tables and replaces with old backup. Preserves active admin.</span>
                </div>
              </div>
            </label>
          </div>

          <div style="margin-top: 24px;">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px;">
              <label style="font-size: 13.5px; font-weight: 600; color: #334155; margin: 0;">
                Data Categories to Include:
              </label>
              <div style="font-size: 12px;">
                <a href="javascript:void(0)" onclick="toggleAllTables(true)" style="color: #2563eb; text-decoration: none; margin-right: 8px;">Select All</a>
                <a href="javascript:void(0)" onclick="toggleAllTables(false)" style="color: #64748b; text-decoration: none;">Deselect All</a>
              </div>
            </div>

            <div class="tables-grid">
              <label class="table-toggle-item">
                <input type="checkbox" name="tables[]" value="resumes" checked class="table-chk">
                <span>Resumes & Sections</span>
              </label>
              <label class="table-toggle-item">
                <input type="checkbox" name="tables[]" value="users" checked class="table-chk">
                <span>Users & Accounts</span>
              </label>
              <label class="table-toggle-item">
                <input type="checkbox" name="tables[]" value="candidates" checked class="table-chk">
                <span>Candidate Profiles</span>
              </label>
              <label class="table-toggle-item">
                <input type="checkbox" name="tables[]" value="basic_infos" checked class="table-chk">
                <span>Basic Info & Contacts</span>
              </label>
              <label class="table-toggle-item">
                <input type="checkbox" name="tables[]" value="experiences" checked class="table-chk">
                <span>Work Experiences</span>
              </label>
              <label class="table-toggle-item">
                <input type="checkbox" name="tables[]" value="education" checked class="table-chk">
                <span>Education Entries</span>
              </label>
              <label class="table-toggle-item">
                <input type="checkbox" name="tables[]" value="skills" checked class="table-chk">
                <span>Skills & Proficiencies</span>
              </label>
              <label class="table-toggle-item">
                <input type="checkbox" name="tables[]" value="projects" checked class="table-chk">
                <span>Projects Portfolio</span>
              </label>
              <label class="table-toggle-item">
                <input type="checkbox" name="tables[]" value="certificates" checked class="table-chk">
                <span>Certifications</span>
              </label>
              <label class="table-toggle-item">
                <input type="checkbox" name="tables[]" value="languages" checked class="table-chk">
                <span>Languages & Fluency</span>
              </label>
              <label class="table-toggle-item">
                <input type="checkbox" name="tables[]" value="hobbies" checked class="table-chk">
                <span>Hobbies & Interests</span>
              </label>
              <label class="table-toggle-item">
                <input type="checkbox" name="tables[]" value="blog_posts" checked class="table-chk">
                <span>Blog Articles</span>
              </label>
              <label class="table-toggle-item">
                <input type="checkbox" name="tables[]" value="reviews" checked class="table-chk">
                <span>Testimonials & Reviews</span>
              </label>
              <label class="table-toggle-item">
                <input type="checkbox" name="tables[]" value="subscribers" checked class="table-chk">
                <span>Newsletter Subscribers</span>
              </label>
              <label class="table-toggle-item">
                <input type="checkbox" name="tables[]" value="admins" checked class="table-chk">
                <span>Admin Privileges</span>
              </label>
              <label class="table-toggle-item">
                <input type="checkbox" name="tables[]" value="templates" checked class="table-chk">
                <span>Templates (Legacy)</span>
              </label>
            </div>
          </div>

          <!-- Buttons & Controls -->
          <div style="margin-top: 28px; display: flex; gap: 12px; align-items: center; flex-wrap: wrap;">
            <button type="button" id="analyzeBtn" class="btn btn-secondary" onclick="runAnalysis()" style="display: inline-flex; align-items: center; gap: 6px;">
              <x-icon name="search" size="16" />
              <span>Dry-Run Analysis</span>
            </button>

            <button type="submit" id="submitBtn" class="btn btn-primary" onclick="return confirmImport()" style="display: inline-flex; align-items: center; gap: 6px;">
              <x-icon name="database-export" size="16" />
              <span>Execute Import Now</span>
            </button>
            <span id="loadingIndicator" style="display: none; font-size: 13.5px; color: #2563eb; font-weight: 500;">Processing SQL dump, please wait...</span>
          </div>

          <!-- Dry Run Analysis Container -->
          <div id="analysisReport" class="analysis-report"></div>

        </div>
      </div>
    </div>

    <!-- Sidebar Rules & Current Database State -->
    <div>
      <div class="import-card">
        <div class="import-card-header">
          <h3 class="import-card-title">Current Platform Stats</h3>
        </div>
        <div class="import-card-body" style="padding: 16px 20px;">
          <div style="display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #f1f5f9; font-size: 13.5px;">
            <span style="color: #64748b;">Registered Users:</span>
            <strong style="color: #0f172a;">{{ number_format($currentStats['users']) }}</strong>
          </div>
          <div style="display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #f1f5f9; font-size: 13.5px;">
            <span style="color: #64748b;">Candidate Profiles:</span>
            <strong style="color: #0f172a;">{{ number_format($currentStats['candidates']) }}</strong>
          </div>
          <div style="display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #f1f5f9; font-size: 13.5px;">
            <span style="color: #64748b;">Resumes in Database:</span>
            <strong style="color: #0f172a;">{{ number_format($currentStats['resumes']) }}</strong>
          </div>
          <div style="display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #f1f5f9; font-size: 13.5px;">
            <span style="color: #64748b;">Blog Posts:</span>
            <strong style="color: #0f172a;">{{ number_format($currentStats['blog_posts']) }}</strong>
          </div>
          <div style="display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #f1f5f9; font-size: 13.5px;">
            <span style="color: #64748b;">Reviews:</span>
            <strong style="color: #0f172a;">{{ number_format($currentStats['reviews']) }}</strong>
          </div>
          <div style="display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #f1f5f9; font-size: 13.5px;">
            <span style="color: #64748b;">Subscribers:</span>
            <strong style="color: #0f172a;">{{ number_format($currentStats['subscribers']) }}</strong>
          </div>
          <div style="display: flex; justify-content: space-between; padding: 8px 0; font-size: 13.5px;">
            <span style="color: #64748b;">Active Templates:</span>
            <strong style="color: #0f172a;">{{ number_format($currentStats['templates']) }}</strong>
          </div>
        </div>
      </div>

      <div class="import-card" style="border-left: 4px solid #3b82f6;">
        <div class="import-card-header" style="background: #eff6ff;">
          <h3 class="import-card-title" style="color: #1e40af; font-size: 14px;">
            <x-icon name="info-circle" size="16" />
            Data Sanitization Rules
          </h3>
        </div>
        <div class="import-card-body" style="font-size: 13px; color: #475569; line-height: 1.5;">
          <p style="margin: 0 0 10px;">
            <strong>Adequate Data Imported:</strong>
            All genuine user profiles, resume contents (experiences, education, skills, projects, certificates, languages, hobbies), blog articles, verified reviews, and newsletter subscriptions are migrated.
          </p>
          <p style="margin: 0 0 10px;">
            <strong>Extra Data Eliminated:</strong>
            Obsolete tables like <code>cover_letters</code>, legacy payment provider IDs (Stripe, Paddle), AI monthly limits, banned user flags, and recruiter toggles from the old version are excluded automatically.
          </p>
          <p style="margin: 0;">
            <strong>Editor Sync:</strong>
            For all imported resumes, the JSON <code>data</code> attribute is automatically assembled from relational records so resumes open instantly inside the visual builder.
          </p>
        </div>
      </div>
    </div>
  </div>
</form>

@push('scripts')
<script>
  function selectServerFile(cardEl, path) {
    document.querySelectorAll('.detected-file-card').forEach(c => c.classList.remove('is-selected'));
    cardEl.classList.add('is-selected');
    const radio = cardEl.querySelector('input[type="radio"]');
    if (radio) radio.checked = true;

    // Reset uploaded file input
    const fileInput = document.getElementById('sqlFileInput');
    if (fileInput) fileInput.value = '';
    document.getElementById('selectedFileName').style.display = 'none';
  }

  function handleFileSelect(input) {
    const file = input.files && input.files[0];
    if (file) {
      document.querySelectorAll('.detected-file-card').forEach(c => {
        c.classList.remove('is-selected');
        const r = c.querySelector('input[type="radio"]');
        if (r) r.checked = false;
      });

      const label = document.getElementById('selectedFileName');
      label.textContent = 'Selected: ' + file.name + ' (' + (file.size / (1024 * 1024)).toFixed(2) + ' MB)';
      label.style.display = 'block';
    }
  }

  function selectMode(cardEl) {
    document.querySelectorAll('.mode-card').forEach(c => c.classList.remove('is-active'));
    cardEl.classList.add('is-active');
  }

  function toggleAllTables(checked) {
    document.querySelectorAll('.table-chk').forEach(chk => chk.checked = checked);
  }

  async function runAnalysis() {
    const form = document.getElementById('importForm');
    const formData = new FormData(form);
    const reportBox = document.getElementById('analysisReport');
    const indicator = document.getElementById('loadingIndicator');

    indicator.style.display = 'inline';
    indicator.textContent = 'Analyzing SQL backup structures...';
    reportBox.style.display = 'none';

    try {
      const res = await fetch("{{ route('admin.import.analyze') }}", {
        method: "POST",
        headers: {
          "X-CSRF-TOKEN": "{{ csrf_token() }}",
          "Accept": "application/json"
        },
        body: formData
      });

      const data = await res.json();
      indicator.style.display = 'none';

      if (!data.success) {
        alert(data.message || 'Analysis failed.');
        return;
      }

      const a = data.analysis;
      let html = `
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px;">
          <h3 style="font-size: 16px; font-weight: 700; color: #0f172a; margin: 0;">
            Dry-Run Analysis Results
          </h3>
          <span class="tag-badge tag-green">${a.summary.total_adequate_rows.toLocaleString()} Adequate Rows Found</span>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px; margin-bottom: 18px;">
          <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px;">
            <div style="font-size: 11px; text-transform: uppercase; color: #64748b; font-weight: 600;">Tables in Backup</div>
            <div style="font-size: 20px; font-weight: 700; color: #0f172a;">${a.summary.total_tables_found}</div>
          </div>
          <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px;">
            <div style="font-size: 11px; text-transform: uppercase; color: #64748b; font-weight: 600;">Adequate Tables</div>
            <div style="font-size: 20px; font-weight: 700; color: #10b981;">${a.summary.adequate_tables_count}</div>
          </div>
          <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px;">
            <div style="font-size: 11px; text-transform: uppercase; color: #64748b; font-weight: 600;">Eliminated Tables</div>
            <div style="font-size: 20px; font-weight: 700; color: #ef4444;">${a.summary.eliminated_tables_count}</div>
          </div>
          <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px;">
            <div style="font-size: 11px; text-transform: uppercase; color: #64748b; font-weight: 600;">Eliminated Rows</div>
            <div style="font-size: 20px; font-weight: 700; color: #ef4444;">${a.summary.total_eliminated_rows}</div>
          </div>
        </div>
      `;

      if (a.eliminated_tables && a.eliminated_tables.length > 0) {
        html += `
          <div style="background: #fef2f2; border: 1px solid #fee2e2; border-radius: 8px; padding: 14px; margin-bottom: 16px;">
            <strong style="color: #991b1b; font-size: 13.5px;">Extra Tables Being Eliminated:</strong>
            <ul style="margin: 6px 0 0 18px; color: #7f1d1d; font-size: 13px;">
        `;
        a.eliminated_tables.forEach(et => {
          html += `<li><strong>${et.table}</strong>: ${et.rows_count} records. (${et.reason})</li>`;
        });
        html += `</ul></div>`;
      }

      html += `
        <div style="font-weight: 600; font-size: 13.5px; color: #334155; margin-bottom: 8px;">Breakdown of Tables to be Imported:</div>
        <table class="admin-table" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden;">
          <thead>
            <tr>
              <th>Target Table</th>
              <th>Records Found</th>
              <th>Extra Columns Eliminated</th>
              <th>New Columns Auto-Filled</th>
            </tr>
          </thead>
          <tbody>
      `;

      for (const [tbl, info] of Object.entries(a.adequate_tables)) {
        const extraCols = info.extra_columns_eliminated.length > 0 
          ? `<span class="tag-badge tag-amber">${info.extra_columns_eliminated.length} eliminated (${info.extra_columns_eliminated.slice(0, 3).join(', ')}${info.extra_columns_eliminated.length > 3 ? '...' : ''})</span>`
          : `<span style="color: #94a3b8; font-size: 12px;">None</span>`;

        const filledCols = info.new_columns_filled.length > 0
          ? `<span class="tag-badge tag-blue">${info.new_columns_filled.join(', ')}</span>`
          : `<span style="color: #94a3b8; font-size: 12px;">None</span>`;

        html += `
          <tr>
            <td><strong>${tbl}</strong></td>
            <td>${info.rows_count.toLocaleString()}</td>
            <td>${extraCols}</td>
            <td>${filledCols}</td>
          </tr>
        `;
      }

      html += `</tbody></table>`;
      reportBox.innerHTML = html;
      reportBox.style.display = 'block';
    } catch (e) {
      indicator.style.display = 'none';
      alert('Error analyzing backup: ' + e.message);
    }
  }

  function confirmImport() {
    const mode = document.querySelector('input[name="mode"]:checked')?.value || 'upsert';
    let msg = "Are you sure you want to proceed with importing the legacy database in " + mode.toUpperCase() + " mode?";
    if (mode === 'clean') {
      msg = "WARNING: Clean slate mode will truncate current app tables and replace them with legacy backup records (your current admin login will be preserved). Are you sure you wish to continue?";
    }
    const confirmed = confirm(msg);
    if (confirmed) {
      document.getElementById('loadingIndicator').style.display = 'inline';
      document.getElementById('loadingIndicator').textContent = 'Executing database import... Please do not close this window.';
    }
    return confirmed;
  }
</script>
@endpush
@endsection
