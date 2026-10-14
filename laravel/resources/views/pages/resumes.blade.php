@extends('layouts.app')

@section('title', 'My Resumes — HResume')
@section('page_name', 'resumes')

@section('content')
  <main class="container page" style="min-height: 80vh; padding-top: 36px; padding-bottom: 64px;">
    <div class="page-head" style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 24px;">
      <div>
        <h1 style="font-size: 28px; margin-bottom: 4px;">My Resumes</h1>
        <p class="muted">{{ $resumes->count() }} {{ Str::plural('resume', $resumes->count()) }} created</p>
      </div>
      <div style="display: flex; gap: 10px; align-items: center;">
        <button class="btn btn-secondary" id="openImportResumeModal">
          <svg viewBox="0 0 20 20" width="16" height="16" fill="currentColor" style="margin-right: 6px;"><path fill-rule="evenodd" d="M3 17a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zM6.293 6.707a1 1 0 010-1.414l3-3a1 1 0 011.414 0l3 3a1 1 0 01-1.414 1.414L11 5.414V13a1 1 0 11-2 0V5.414L7.707 6.707a1 1 0 01-1.414 0z" clip-rule="evenodd"/></svg>
          Import JSON
        </button>
        <button class="btn btn-primary" id="openNewResumeModal">
          <svg viewBox="0 0 20 20" width="16" height="16" fill="currentColor" style="margin-right: 6px;"><path d="M10 4a1 1 0 0 1 1 1v4h4a1 1 0 1 1 0 2h-4v4a1 1 0 1 1-2 0v-4H5a1 1 0 1 1 0-2h4V5a1 1 0 0 1 1-1z"/></svg>
          New resume
        </button>
      </div>
    </div>

    @if($resumes->isEmpty())
      <div class="empty-state" style="text-align: center; padding: 64px 20px; background: #ffffff; border: 1px dashed #d1d5db; border-radius: 12px; margin-top: 20px;">
        <div style="font-size: 40px; margin-bottom: 12px;">📄</div>
        <h3 style="font-size: 18px; font-weight: 600; margin-bottom: 8px;">No resumes yet</h3>
        <p class="muted" style="max-width: 400px; margin: 0 auto 20px;">Pick from any of our 33 modern templates and create your first professional resume in minutes, or import an existing JSON resume.</p>
        <div style="display: flex; gap: 12px; justify-content: center; flex-wrap: wrap;">
          <button type="button" class="btn btn-primary btn-lg" id="emptyNewResumeBtn">Choose a template</button>
          <button type="button" class="btn btn-secondary btn-lg" onclick="document.getElementById('importResumeModal').showModal()">Import JSON</button>
        </div>
      </div>
    @else
      <div class="resume-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 24px;">
        @foreach($resumes as $r)
          <div class="resume-card" data-id="{{ $r->id }}" style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 12px; overflow: hidden; display: flex; flex-direction: column; transition: transform 0.2s, box-shadow 0.2s;">
            <a href="{{ route('resumes.edit', $r) }}" class="thumb-wrap" style="display: block; position: relative; height: 260px; padding: 20px 24px 0; background: #f8fafc; border-bottom: 1px solid #e5e7eb; overflow: hidden; text-decoration: none;">
              <div class="resume-card-thumb" id="thumb-{{ $r->id }}" style="width: 100%; border-radius: 6px 6px 0 0; box-shadow: 0 4px 14px rgba(0,0,0,0.08); background: #ffffff;"
                   data-template="{{ $r->template }}" data-color="{{ $r->color }}" data-title="{{ $r->title }}" data-resume-json='@json($r->data)'>
              </div>
            </a>
            <div style="padding: 16px; flex: 1; display: flex; flex-direction: column; justify-content: space-between;">
              <div>
                <h3 style="font-size: 16px; font-weight: 600; margin: 0 0 6px;">
                  <a href="{{ route('resumes.edit', $r) }}" style="color: inherit; text-decoration: none;">{{ $r->title }}</a>
                </h3>
                <div style="display: flex; align-items: center; gap: 8px; font-size: 12.5px; color: #6b7280; margin-bottom: 12px;">
                  <span style="display: inline-block; width: 10px; height: 10px; border-radius: 50%; background: {{ $r->color }};"></span>
                  <span style="text-transform: capitalize;">{{ $r->template }}</span>
                  <span>·</span>
                  <span>{{ $r->updated_at->diffForHumans() }}</span>
                </div>
              </div>
              <div style="display: flex; align-items: center; gap: 8px; border-top: 1px solid #f3f4f6; padding-top: 12px;">
                <a href="{{ route('resumes.edit', $r) }}" class="btn btn-sm btn-primary" style="flex: 1; text-align: center;">Edit</a>
                
                <!-- Quick Export Dropdown -->
                <div class="card-export-wrapper" style="position: relative;">
                  <button type="button" class="btn btn-sm btn-secondary card-export-toggle" title="Export Resume" aria-label="Export Resume">
                    <svg viewBox="0 0 20 20" width="14" height="14" fill="currentColor"><path fill-rule="evenodd" d="M3 17a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm3.293-7.707a1 1 0 011.414 0L9 10.586V3a1 1 0 112 0v7.586l1.293-1.293a1 1 0 111.414 1.414l-3 3a1 1 0 01-1.414 0l-3-3a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                  </button>
                  <div class="card-export-menu" style="display: none; position: absolute; right: 0; bottom: calc(100% + 6px); background: #ffffff; border: 1px solid #e5e7eb; border-radius: 8px; box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1), 0 4px 6px -2px rgba(0,0,0,0.05); min-width: 155px; z-index: 50; padding: 4px;">
                    <a href="{{ route('resumes.export.json', $r) }}" style="display: flex; align-items: center; gap: 8px; padding: 8px 10px; font-size: 13px; color: #374151; text-decoration: none; border-radius: 6px;">
                      <svg viewBox="0 0 20 20" width="14" height="14" fill="currentColor" style="color: #3b82f6;"><path d="M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L15.414 6A2 2 0 0116 7.414V16a2 2 0 01-2 2H6a2 2 0 01-2-2V4z"/></svg>
                      JSON Backup
                    </a>
                    <a href="{{ route('resumes.export.txt', $r) }}" style="display: flex; align-items: center; gap: 8px; padding: 8px 10px; font-size: 13px; color: #374151; text-decoration: none; border-radius: 6px;">
                      <svg viewBox="0 0 20 20" width="14" height="14" fill="currentColor" style="color: #10b981;"><path fill-rule="evenodd" d="M4 4a2 2 0 012-2h8a2 2 0 012 2v12a2 2 0 01-2 2H6a2 2 0 01-2-2V4zm2 3a1 1 0 011-1h6a1 1 0 110 2H7a1 1 0 01-1-1zm1 3a1 1 0 100 2h6a1 1 0 100-2H7zm0 4a1 1 0 100 2h4a1 1 0 100-2H7z" clip-rule="evenodd"/></svg>
                      ATS Text (.txt)
                    </a>
                  </div>
                </div>

                <form action="{{ route('resumes.duplicate', $r) }}" method="POST" style="margin: 0;">
                  @csrf
                  <button type="submit" class="btn btn-sm btn-secondary" title="Duplicate" aria-label="Duplicate">
                    <svg viewBox="0 0 20 20" width="14" height="14" fill="currentColor"><path d="M7 3.5A1.5 1.5 0 0 1 8.5 2h6.75A1.75 1.75 0 0 1 17 3.75V11.5a1.5 1.5 0 0 1-1.5 1.5H14v1.75A1.75 1.75 0 0 1 12.25 16.5H4.75A1.75 1.75 0 0 1 3 14.75V7A1.75 1.75 0 0 1 4.75 5.25H7V3.5zm1.5.5V5.25h3.75A1.75 1.75 0 0 1 14 7V11.5h1.5a.25.25 0 0 0 .25-.25V3.75a.25.25 0 0 0-.25-.25H8.5zm-3.75 3a.25.25 0 0 0-.25.25v7.75c0 .138.112.25.25.25h7.5a.25.25 0 0 0 .25-.25V7.25a.25.25 0 0 0-.25-.25h-7.5z"/></svg>
                  </button>
                </form>

                <form action="{{ route('resumes.destroy', $r) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this resume?');" style="margin: 0;">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="btn btn-sm btn-ghost" style="color: #ef4444;" title="Delete" aria-label="Delete">
                    <svg viewBox="0 0 20 20" width="14" height="14" fill="currentColor"><path fill-rule="evenodd" d="M8.75 1A2.75 2.75 0 0 0 6 3.75v.443c-.795.077-1.584.176-2.365.298a.75.75 0 1 0 .23 1.482l.149-.022.841 10.518A2.75 2.75 0 0 0 7.596 19h4.807a2.75 2.75 0 0 0 2.742-2.53l.841-10.52.149.023a.75.75 0 0 0 .23-1.482A41.03 41.03 0 0 0 14 4.193V3.75A2.75 2.75 0 0 0 11.25 1h-2.5zM10 4c.84 0 1.673.025 2.5.075V3.75c0-.69-.56-1.25-1.25-1.25h-2.5c-.69 0-1.25.56-1.25 1.25v.325C8.327 4.025 9.16 4 10 4zM8.58 7.72a.75.75 0 0 0-1.5.06l.3 7.5a.75.75 0 1 0 1.5-.06l-.3-7.5zm4.34.06a.75.75 0 1 0-1.5-.06l-.3 7.5a.75.75 0 1 0 1.5.06l.3-7.5z" clip-rule="evenodd"/></svg>
                  </button>
                </form>
              </div>
            </div>
          </div>
        @endforeach
      </div>
    @endif
  </main>

  <!-- Import Resume Modal -->
  <dialog id="importResumeModal" class="modal" style="border: none; border-radius: 16px; padding: 0; max-width: 580px; width: 90%; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25);">
    <div style="padding: 24px; border-bottom: 1px solid #e5e7eb; display: flex; justify-content: space-between; align-items: center;">
      <div>
        <h2 style="font-size: 20px; margin: 0 0 4px;">Import Resume</h2>
        <p class="muted" style="margin: 0; font-size: 13px;">Upload an existing JSON resume file (.json)</p>
      </div>
      <button type="button" id="closeImportResumeModal" style="background: none; border: none; font-size: 24px; cursor: pointer; color: #6b7280;">&times;</button>
    </div>
    <form action="{{ route('resumes.import') }}" method="POST" enctype="multipart/form-data" style="padding: 24px;">
      @csrf
      <div style="margin-bottom: 20px;">
        <label for="importResumeFile" class="label" style="display: block; margin-bottom: 8px; font-weight: 500;">Select JSON Resume File</label>
        <div style="border: 2px dashed #d1d5db; border-radius: 12px; padding: 32px 20px; text-align: center; background: #f9fafb; cursor: pointer;" onclick="document.getElementById('importResumeFile').click();">
          <svg viewBox="0 0 24 24" width="40" height="40" fill="none" stroke="#6366f1" stroke-width="2" style="margin: 0 auto 12px; display: block;"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
          <div style="font-weight: 600; font-size: 14.5px; margin-bottom: 4px; color: #1f2937;">Click to choose file or drag and drop</div>
          <p class="muted" style="font-size: 12.5px; margin: 0;">Supports HResume JSON backup & JSONResume standard (.json)</p>
          <div id="selectedImportFileName" style="margin-top: 10px; font-size: 13px; font-weight: 600; color: #4f46e5;"></div>
        </div>
        <input type="file" id="importResumeFile" name="resume_file" accept=".json,application/json" required style="display: none;">
      </div>
      <div style="display: flex; justify-content: flex-end; gap: 12px;">
        <button type="button" id="cancelImportResumeBtn" class="btn btn-secondary">Cancel</button>
        <button type="submit" class="btn btn-primary">Import & Open</button>
      </div>
    </form>
  </dialog>

  <!-- New Resume Modal -->
  <dialog id="newResumeModal" class="modal" style="border: none; border-radius: 20px; padding: 0; max-width: 960px; width: 94%; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25); background: #ffffff; overflow: hidden;">
    <div style="padding: 20px 28px; border-bottom: 1px solid #e5e7eb; display: flex; justify-content: space-between; align-items: center; background: #ffffff;">
      <div>
        <h2 style="font-size: 20px; font-weight: 700; margin: 0 0 4px; color: #0f172a;">Choose a Template</h2>
        <p class="muted" style="margin: 0; font-size: 13.5px;">Select a design to start your resume. You can rename and customize everything in the editor.</p>
      </div>
      <button type="button" id="closeNewResumeModal" style="background: none; border: none; font-size: 26px; cursor: pointer; color: #64748b; padding: 4px; line-height: 1;">&times;</button>
    </div>

    <!-- Filter Pills -->
    <div style="padding: 12px 28px; background: #f8fafc; border-bottom: 1px solid #f1f5f9; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
      <div class="filter-tabs" id="modalFilterTabs" style="display: flex; gap: 6px;">
        <button type="button" class="btn btn-sm is-active" data-filter="all" style="font-size: 12px; border-radius: 999px; padding: 4px 12px; border: 1px solid #18181b; background: #18181b; color: #ffffff;">All (33)</button>
        <button type="button" class="btn btn-sm btn-ghost" data-filter="one" style="font-size: 12px; border-radius: 999px; padding: 4px 12px; border: 1px solid #e2e8f0; color: #475569;">1 Column</button>
        <button type="button" class="btn btn-sm btn-ghost" data-filter="two" style="font-size: 12px; border-radius: 999px; padding: 4px 12px; border: 1px solid #e2e8f0; color: #475569;">2 Columns</button>
        <button type="button" class="btn btn-sm btn-ghost" data-filter="photo" style="font-size: 12px; border-radius: 999px; padding: 4px 12px; border: 1px solid #e2e8f0; color: #475569;">With Photo</button>
      </div>
      <span style="font-size: 12.5px; color: #64748b;">Click any template to begin</span>
    </div>

    <!-- Templates Grid -->
    <div id="modalTemplateGrid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 18px; padding: 24px 28px; max-height: 60vh; overflow-y: auto; background: #fafafa;">
      <!-- Populated dynamically via JS from window.CVRender.TEMPLATES -->
    </div>

    <div style="padding: 14px 28px; border-top: 1px solid #e5e7eb; display: flex; justify-content: flex-end; background: #ffffff;">
      <button type="button" id="cancelNewResumeBtn" class="btn btn-secondary btn-sm">Close</button>
    </div>
  </dialog>
@endsection

@push('styles')
  <style>
    .modal-template-card:hover {
      transform: translateY(-4px);
      box-shadow: 0 12px 24px -6px rgba(0,0,0,0.12) !important;
      border-color: #3b82f6 !important;
    }
  </style>
@endpush

@push('scripts')
  <script src="{{ asset('js/store.js') }}"></script>
  <script src="{{ asset('js/render.js?v=canadian') }}"></script>
  <script>
    document.addEventListener('DOMContentLoaded', () => {
      function renderAllThumbs() {
        if (!window.CVRender || !window.CVRender.mountThumb) return;

        document.querySelectorAll('.resume-card-thumb').forEach((el) => {
          const template = el.dataset.template || 'classic';
          const color = el.dataset.color || '#3b82f6';
          let resumeData = null;
          try {
            resumeData = JSON.parse(el.dataset.resumeJson);
          } catch (e) {}

          // Ensure personal data has fallback so thumbnail is never blank
          if (!resumeData || !resumeData.personal || !resumeData.personal.fullName) {
            resumeData = resumeData || {};
            resumeData.personal = resumeData.personal || {};
            if (!resumeData.personal.fullName) {
              resumeData.personal.fullName = el.dataset.title || 'Resume';
            }
          }

          window.CVRender.mountThumb(el, resumeData, template, color);
        });
      }

      // Initial mount
      renderAllThumbs();
      if (document.fonts) {
        document.fonts.ready.then(renderAllThumbs);
      }

      // Render templates into New Resume Modal
      const modalGrid = document.getElementById('modalTemplateGrid');
      const createUrl = "{{ route('resumes.create') }}";

      function renderModalTemplates(filter = 'all') {
        if (!modalGrid || !window.CVRender || !window.CVRender.TEMPLATES) return;
        
        const templates = window.CVRender.TEMPLATES.filter(t => {
          if (filter === 'one') return t.layout === 'one';
          if (filter === 'two') return t.layout === 'two';
          if (filter === 'photo') return t.photo;
          return true;
        });

        modalGrid.innerHTML = templates.map(t => `
          <a href="${createUrl}?template=${encodeURIComponent(t.id)}" class="modal-template-card" data-template="${t.id}" style="border: 1px solid #e2e8f0; border-radius: 12px; background: #ffffff; overflow: hidden; text-decoration: none; color: inherit; display: flex; flex-direction: column; transition: all 0.2s ease; box-shadow: 0 1px 3px rgba(0,0,0,0.04);">
            <div style="height: 220px; background: #f8fafc; padding: 12px 14px 0; overflow: hidden; position: relative; border-bottom: 1px solid #f1f5f9;">
              <div class="modal-card-thumb" id="modal-thumb-${t.id}" style="width: 100%; border-radius: 4px 4px 0 0; box-shadow: 0 4px 10px rgba(0,0,0,0.08); background: #ffffff;"></div>
            </div>
            <div style="padding: 12px 14px; display: flex; justify-content: space-between; align-items: center;">
              <div>
                <strong style="display: block; font-size: 14px; font-weight: 600; color: #1e293b;">${t.name}</strong>
                <span style="font-size: 11.5px; color: #64748b;">${t.layout === 'two' ? '2 columns' : '1 column'}${t.photo ? ' · Photo' : ''}</span>
              </div>
              <span class="btn btn-sm btn-primary" style="padding: 4px 10px; font-size: 12px; pointer-events: none;">Select</span>
            </div>
          </a>
        `).join('');

        // Mount thumbnail for each template card
        requestAnimationFrame(() => {
          templates.forEach(t => {
            const thumbEl = document.getElementById(`modal-thumb-${t.id}`);
            if (thumbEl && window.CVRender.mountThumb) {
              window.CVRender.mountThumb(thumbEl, window.CVRender.SAMPLE, t.id);
            }
          });
        });
      }

      // Filter tabs event listener
      const filterTabs = document.getElementById('modalFilterTabs');
      if (filterTabs) {
        filterTabs.addEventListener('click', (e) => {
          const btn = e.target.closest('[data-filter]');
          if (!btn) return;
          filterTabs.querySelectorAll('button').forEach(b => {
            b.classList.remove('is-active');
            b.style.background = 'transparent';
            b.style.color = '#475569';
          });
          btn.classList.add('is-active');
          btn.style.background = '#18181b';
          btn.style.color = '#ffffff';
          btn.style.borderColor = '#18181b';
          renderModalTemplates(btn.dataset.filter);
        });
      }

      // New resume modal handlers
      const modal = document.getElementById('newResumeModal');
      const openBtn = document.getElementById('openNewResumeModal');
      const closeBtn = document.getElementById('closeNewResumeModal');
      const cancelBtn = document.getElementById('cancelNewResumeBtn');

      const openModal = () => {
        modal.showModal();
        renderModalTemplates();
      };

      if (modal && openBtn) {
        openBtn.addEventListener('click', openModal);
        if (closeBtn) closeBtn.addEventListener('click', () => modal.close());
        if (cancelBtn) cancelBtn.addEventListener('click', () => modal.close());
        modal.addEventListener('click', (e) => {
          if (e.target === modal) modal.close();
        });
      }

      const emptyBtn = document.getElementById('emptyNewResumeBtn');
      if (modal && emptyBtn) {
        emptyBtn.addEventListener('click', openModal);
      }

      // Import resume modal handlers
      const importModal = document.getElementById('importResumeModal');
      const openImportBtn = document.getElementById('openImportResumeModal');
      const closeImportBtn = document.getElementById('closeImportResumeModal');
      const cancelImportBtn = document.getElementById('cancelImportResumeBtn');
      const importFileInput = document.getElementById('importResumeFile');
      const selectedFileName = document.getElementById('selectedImportFileName');

      if (importModal && openImportBtn) {
        openImportBtn.addEventListener('click', () => importModal.showModal());
        if (closeImportBtn) closeImportBtn.addEventListener('click', () => importModal.close());
        if (cancelImportBtn) cancelImportBtn.addEventListener('click', () => importModal.close());
        importModal.addEventListener('click', (e) => {
          if (e.target === importModal) importModal.close();
        });
      }

      if (importFileInput) {
        importFileInput.addEventListener('change', () => {
          if (importFileInput.files.length) {
            selectedFileName.textContent = `Selected: ${importFileInput.files[0].name}`;
          } else {
            selectedFileName.textContent = '';
          }
        });
      }

      // Card export dropdowns
      document.querySelectorAll('.card-export-toggle').forEach((toggle) => {
        toggle.addEventListener('click', (e) => {
          e.stopPropagation();
          const menu = toggle.nextElementSibling;
          const isVisible = menu.style.display === 'block';
          document.querySelectorAll('.card-export-menu').forEach(m => m.style.display = 'none');
          menu.style.display = isVisible ? 'none' : 'block';
        });
      });

      document.addEventListener('click', () => {
        document.querySelectorAll('.card-export-menu').forEach(m => m.style.display = 'none');
      });
    });
  </script>
@endpush
