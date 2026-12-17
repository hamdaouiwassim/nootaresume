@extends('layouts.editor')

@section('title', $resume->title . ' — Editor — NootaResume')

@section('content')
  <header class="editor-topbar">
    <a href="{{ route('resumes.index') }}" class="btn btn-ghost btn-sm">
      <x-icon name="nav-arrow-left" size="14" style="margin-right: 4px;" />
      Back
    </a>
    <input class="title-input" id="titleInput" value="{{ $resume->title }}" aria-label="Resume name" autocomplete="off">
    <span class="save-status" id="saveStatus">Saved</span>

    <button type="button" class="ats-pill" id="atsCheckerTrigger" title="View ATS Score & Recommendations">
      <span class="ats-score-badge" id="atsScoreValue">--%</span>
      <span class="ats-label">ATS Score</span>
    </button>

    <div class="spacer"></div>
    <div class="editor-topbar-actions">
      <button type="button" class="btn btn-secondary btn-sm mobile-only" id="togglePreview">Preview</button>

      <label class="btn btn-secondary btn-sm" id="importJsonBtn" title="Import resume data from JSON"
        style="cursor: pointer; display: inline-flex; align-items: center; gap: 4px;">
        <x-icon name="upload" size="14" />
        <span>Import</span>
        <input type="file" id="importFileInput" accept=".json,application/json" hidden>
      </label>

      <div class="dropdown" id="exportDropdown" style="position: relative; display: inline-block;">
        <button type="button" class="btn btn-primary btn-sm" id="exportMenuTrigger"
          style="display: inline-flex; align-items: center; gap: 6px;">
          <x-icon name="download" size="14" />
          <span>Export</span>
          <x-icon name="nav-arrow-down" size="12" />
        </button>
        <div class="dropdown-menu" id="exportDropdownMenu"
          style="display: none; position: absolute; right: 0; top: calc(100% + 6px); background: #ffffff; border: 1px solid #e5e7eb; border-radius: 10px; box-shadow: 0 10px 25px -5px rgba(0,0,0,0.15), 0 8px 10px -6px rgba(0,0,0,0.1); min-width: 220px; z-index: 1000; padding: 6px;">
          <button type="button" class="export-option" id="exportPdfBtn"
            style="display: flex; align-items: center; gap: 10px; width: 100%; padding: 8px 12px; background: none; border: none; font-size: 13.5px; color: #1f2937; text-align: left; border-radius: 6px; cursor: pointer;">
            <x-icon name="page" size="16" style="color: #ef4444;" />
            <div>
              <div style="font-weight: 500;">Download PDF</div>
              <div style="font-size: 11px; color: #6b7280;">ATS vector PDF, pixel-perfect</div>
            </div>
          </button>
          <button type="button" class="export-option" id="exportTxtBtn"
            style="display: flex; align-items: center; gap: 10px; width: 100%; padding: 8px 12px; background: none; border: none; font-size: 13.5px; color: #1f2937; text-align: left; border-radius: 6px; cursor: pointer;">
            <x-icon name="text-box" size="16" style="color: #10b981;" />
            <div>
              <div style="font-weight: 500;">Export Plain Text (.txt)</div>
              <div style="font-size: 11px; color: #6b7280;">ATS optimized format</div>
            </div>
          </button>
          <button type="button" class="export-option" id="copyTxtBtn"
            style="display: flex; align-items: center; gap: 10px; width: 100%; padding: 8px 12px; background: none; border: none; font-size: 13.5px; color: #1f2937; text-align: left; border-radius: 6px; cursor: pointer;">
            <x-icon name="copy" size="16" style="color: #8b5cf6;" />
            <div>
              <div style="font-weight: 500;">Copy ATS Text</div>
              <div style="font-size: 11px; color: #6b7280;">Copy to clipboard</div>
            </div>
          </button>
          <div style="border-top: 1px solid #f3f4f6; margin: 4px 0;"></div>
          <button type="button" class="export-option" id="exportJsonBtn"
            style="display: flex; align-items: center; gap: 10px; width: 100%; padding: 8px 12px; background: none; border: none; font-size: 13.5px; color: #1f2937; text-align: left; border-radius: 6px; cursor: pointer;">
            <x-icon name="code" size="16" style="color: #3b82f6;" />
            <div>
              <div style="font-weight: 500;">Export JSON Backup</div>
              <div style="font-size: 11px; color: #6b7280;">Full resume data</div>
            </div>
          </button>
        </div>
      </div>
    </div>
  </header>

  <div class="editor">
    <aside class="editor-panel">
      <nav class="tabs" role="tablist">
        <button class="tab is-active" role="tab" data-tab="details">
          <x-icon name="profile-circle" size="18" class="tab-icon" />
          <span>Details</span>
        </button>
        <button class="tab" role="tab" data-tab="experience">
          <x-icon name="suitcase" size="18" class="tab-icon" />
          <span>Experience</span>
        </button>
        <button class="tab" role="tab" data-tab="education">
          <x-icon name="graduation-cap" size="18" class="tab-icon" />
          <span>Education</span>
        </button>
        <button class="tab" role="tab" data-tab="skills">
          <x-icon name="flash" size="18" class="tab-icon" />
          <span>Skills</span>
        </button>
        <button class="tab" role="tab" data-tab="extras">
          <x-icon name="plus-square" size="18" class="tab-icon" />
          <span>Extras</span>
        </button>
        <button class="tab" role="tab" data-tab="design">
          <x-icon name="palette" size="18" class="tab-icon" />
          <span>Design</span>
        </button>
      </nav>

      <div class="panel-scroll" id="panelScroll">
        <!-- Details -->
        <section class="panel" data-panel="details">
          <h2>Personal details</h2>
          <p>How employers will contact you.</p>
          <div class="form">
            <div class="photo-field">
              <div class="photo-preview" id="photoPreview"></div>
              <div>
                <span class="label">Photo</span>
                <p class="field-hint">Shown on templates with a photo (Vancouver, Toronto, Professional, Creative, Fresh,
                  etc.).</p>
                <div class="photo-actions">
                  <label class="btn btn-secondary btn-sm">
                    <span id="photoButtonLabel">Upload photo</span>
                    <input type="file" id="photoInput" accept="image/png, image/jpeg, image/webp" hidden>
                  </label>
                  <button type="button" class="btn btn-ghost btn-sm" id="photoRemove" hidden>Remove</button>
                </div>
              </div>
            </div>
            <div class="grid-2">
              <div class="field">
                <label for="fullName">Full name</label>
                <input id="fullName" data-bind="personal.fullName">
              </div>
              <div class="field">
                <label for="jobTitle">Job title</label>
                <input id="jobTitle" data-bind="personal.jobTitle" placeholder="e.g. Marketing Manager">
              </div>
              <div class="field">
                <label for="pEmail">Email</label>
                <input id="pEmail" type="email" data-bind="personal.email">
              </div>
              <div class="field">
                <label for="phone">Phone</label>
                <input id="phone" type="tel" data-bind="personal.phone">
              </div>
              <div class="field">
                <label for="location">Location</label>
                <input id="location" data-bind="personal.location" placeholder="City, Country">
              </div>
              <div class="field">
                <label for="website">Website</label>
                <input id="website" data-bind="personal.website">
              </div>
            </div>
            <div class="field">
              <label for="summary">Professional summary</label>
              <textarea id="summary" data-bind="summary" rows="5"
                placeholder="Two or three sentences about your experience and what you are looking for."></textarea>
            </div>
          </div>

          <div class="panel-group">
            <h3>Social links</h3>
            <p>LinkedIn, GitHub, portfolio or other profiles.</p>
            <div class="entries" data-list="socials"></div>
            <button class="btn btn-secondary btn-block" data-add="socials">Add link</button>
          </div>
        </section>

        <!-- Experience -->
        <section class="panel" data-panel="experience" hidden>
          <h2>Experience</h2>
          <p>Start with your most recent position. Put each achievement on its own line.</p>
          <div class="entries" data-list="experience"></div>
          <button class="btn btn-secondary btn-block" data-add="experience">Add position</button>
        </section>

        <!-- Education -->
        <section class="panel" data-panel="education" hidden>
          <h2>Education</h2>
          <p>Degrees, diplomas and relevant courses.</p>
          <div class="entries" data-list="education"></div>
          <button class="btn btn-secondary btn-block" data-add="education">Add education</button>
        </section>

        <!-- Skills -->
        <section class="panel" data-panel="skills" hidden>
          <h2>Skills</h2>
          <p>Press Enter after each item.</p>
          <div class="form">
            <div class="field">
              <span class="label">Skills</span>
              <div class="tag-input" data-tags="skills">
                <input type="text" placeholder="e.g. Project management, or Figma 4/5" aria-label="Add a skill">
              </div>
            </div>
            <div class="field">
              <span class="label">Languages</span>
              <div class="tag-input" data-tags="languages">
                <input type="text" placeholder="e.g. French — Fluent, or French 8/10" aria-label="Add a language">
              </div>
            </div>
          </div>
        </section>

        <!-- Extras -->
        <section class="panel" data-panel="extras" hidden>
          <h2>Extras</h2>
          <p>Optional sections. Anything left empty is not shown on your resume.</p>

          <div class="panel-group">
            <h3>Projects</h3>
            <div class="entries" data-list="projects"></div>
            <button class="btn btn-secondary btn-block" data-add="projects">Add project</button>
          </div>

          <div class="panel-group">
            <h3>Certificates</h3>
            <div class="entries" data-list="certificates"></div>
            <button class="btn btn-secondary btn-block" data-add="certificates">Add certificate</button>
          </div>

          <div class="panel-group">
            <h3>Hobbies</h3>
            <div class="tag-input" data-tags="hobbies">
              <input type="text" placeholder="e.g. Photography" aria-label="Add a hobby">
            </div>
          </div>
        </section>

        <!-- Design -->
        <section class="panel" data-panel="design" hidden>
          <h2>Design</h2>
          <p>Change the look at any time. Your content stays the same.</p>
          <div class="design-group">
            <span class="label">Template</span>
            <div class="template-picker" id="templatePicker"></div>
          </div>
          <div class="design-group">
            <span class="label">Accent color</span>
            <div class="swatches" id="swatches"></div>
          </div>
          <div class="design-group">
            <span class="label">Section Layout Order</span>
            <p class="field-hint" style="margin-bottom: 8px;">Reorder how sections appear on your resume.</p>
            <div id="sectionOrderList" style="display: flex; flex-direction: column; gap: 6px;"></div>
          </div>
          <div class="design-group">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 4px;">
              <span class="label" style="margin: 0;">Resume Headings &amp; Fixed Terms</span>
              <button type="button" class="btn btn-ghost btn-sm" id="resetLabelsBtn"
                style="font-size: 11.5px; padding: 2px 8px;">Reset defaults</button>
            </div>
            <p class="field-hint" style="margin-bottom: 10px;">Customize or translate fixed resume labels like "About me",
              "Email address", or "Present". Leave blank to use template defaults.</p>
            <div id="customLabelsGrid" class="grid-2" style="gap: 10px;"></div>
          </div>
        </section>
      </div>

      <div class="panel-footer">
        <button class="btn btn-ghost btn-sm" id="prevTab">Previous</button>
        <button class="btn btn-secondary btn-sm" id="nextTab">Next</button>
      </div>
    </aside>

    <section class="editor-preview" id="previewPane">
      <div class="page-notice" id="pageNotice" hidden>
        <span id="pageCount"></span>
        <button type="button" class="btn btn-secondary btn-sm" id="pageBreaksButton" aria-expanded="false"
          aria-controls="pageBreaksMenu">Page breaks</button>
        <div class="page-breaks-menu" id="pageBreaksMenu" hidden>
          <p>Start a section on a new page</p>
          <div class="page-breaks-list" id="pageBreaksList"></div>
        </div>
      </div>
      <div class="preview-frame" id="previewFrame"></div>
    </section>
  </div>

  <!-- Pro Upgrade Modal -->
  <dialog id="proUpgradeModal" class="modal"
    style="border: none; border-radius: 16px; padding: 0; max-width: 480px; width: 90%; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25);">
    <div
      style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); padding: 28px 24px 24px; color: #ffffff; border-radius: 16px 16px 0 0; position: relative;">
      <div
        style="display: inline-flex; align-items: center; gap: 6px; background: rgba(254, 243, 199, 0.15); border: 1px solid rgba(254, 243, 199, 0.3); color: #fde68a; font-size: 11.5px; font-weight: 700; padding: 3px 9px; border-radius: 999px; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 12px;">
        PRO TEMPLATE
      </div>
      <h3 style="font-size: 22px; font-weight: 700; margin: 0 0 6px; color: #ffffff;">
        Unlock <span id="proModalTemplateName" style="color: #60a5fa;">Template</span>
      </h3>
      <p style="font-size: 13.5px; color: #94a3b8; margin: 0; line-height: 1.5;">
        This handcrafted layout is exclusively available on the NootaResume Pro plan.
      </p>
    </div>

    <div style="padding: 24px; background: #ffffff; border-radius: 0 0 16px 16px;">
      <ul
        style="list-style: none; padding: 0; margin: 0 0 24px; display: flex; flex-direction: column; gap: 12px; font-size: 13.5px; color: #334155;">
        <li style="display: flex; align-items: center; gap: 10px;">
          <span
            style="width: 20px; height: 20px; border-radius: 50%; background: #eff6ff; color: #2563eb; display: inline-flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 700;">✓</span>
          <span>Access all <strong>33 modern, executive &amp; Europass</strong> designs</span>
        </li>
        <li style="display: flex; align-items: center; gap: 10px;">
          <span
            style="width: 20px; height: 20px; border-radius: 50%; background: #eff6ff; color: #2563eb; display: inline-flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 700;">✓</span>
          <span><strong>Unlimited resumes</strong> customized for different job applications</span>
        </li>
        <li style="display: flex; align-items: center; gap: 10px;">
          <span
            style="width: 20px; height: 20px; border-radius: 50%; background: #eff6ff; color: #2563eb; display: inline-flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 700;">✓</span>
          <span>High-resolution print-ready <strong>unbranded PDF export</strong></span>
        </li>
      </ul>

      <div style="display: flex; flex-wrap: wrap; gap: 10px; align-items: center;">
        <a href="{{ route('pricing') }}" target="_blank" class="btn btn-primary"
          style="flex: 1; background: #2563eb; color: #fff; text-align: center; text-decoration: none; padding: 10px 16px; border-radius: 8px; font-weight: 600; font-size: 14px;">
          Upgrade to Pro
        </a>
        <button type="button" class="btn btn-secondary" id="closeProUpgradeModal"
          style="padding: 10px 16px; border-radius: 8px; font-size: 14px;">
          Keep Classic
        </button>
      </div>
    </div>
  </dialog>

  <!-- ATS Readiness & Content Quality Modal -->
  <dialog id="atsCheckerModal" class="ats-dialog"
    style="max-width: 620px; width: 92%; border: none; border-radius: 16px; padding: 0; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25); background: #ffffff; color: #1e293b; overflow: hidden;">
    <div
      style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); color: #ffffff; padding: 24px; position: relative;">
      <button type="button" id="closeAtsModalBtn" aria-label="Close"
        style="position: absolute; top: 16px; right: 16px; background: rgba(255,255,255,0.1); border: none; color: #ffffff; width: 32px; height: 32px; border-radius: 50%; font-size: 20px; cursor: pointer; display: flex; align-items: center; justify-content: center; line-height: 1;">&times;</button>
      <div style="display: flex; align-items: center; gap: 16px;">
        <div id="atsModalScoreBadge"
          style="width: 72px; height: 72px; border-radius: 50%; display: flex; flex-direction: column; align-items: center; justify-content: center; background: #10b981; font-weight: 800; font-size: 22px; color: #ffffff; box-shadow: 0 4px 14px rgba(0,0,0,0.3); flex-shrink: 0;">
          <span id="atsModalScoreNumber">0%</span>
        </div>
        <div>
          <div style="display: flex; align-items: center; gap: 8px;">
            <h3 style="margin: 0; font-size: 19px; font-weight: 700; color: #ffffff;">ATS Readiness & Content Score</h3>
            <span id="atsModalStatusPill"
              style="font-size: 11px; font-weight: 700; padding: 2px 8px; border-radius: 9999px; background: rgba(16,185,129,0.2); color: #34d399; border: 1px solid rgba(52,211,153,0.3);">ATS
              Strong</span>
          </div>
          <p id="atsModalSummaryText" style="margin: 6px 0 0; font-size: 13px; color: #94a3b8; line-height: 1.4;">
            Live analysis comparing your resume against modern ATS scanning criteria.
          </p>
        </div>
      </div>
    </div>

    <div style="padding: 24px; max-height: 70vh; overflow-y: auto;">
      <h4
        style="margin: 0 0 12px; font-size: 13px; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b; font-weight: 700;">
        Score Breakdown</h4>
      <div id="atsBreakdownList" style="display: flex; flex-direction: column; gap: 10px; margin-bottom: 24px;"></div>

      <h4
        style="margin: 0 0 12px; font-size: 13px; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b; font-weight: 700;">
        Actionable Recommendations</h4>
      <div id="atsSuggestionsList" style="display: flex; flex-direction: column; gap: 8px;"></div>
    </div>
  </dialog>

  <!-- Checkout Paywall Modal -->
  <x-checkout-modal :currentTemplate="$resume->template ?? 'classic-minimal'" />
@endsection

@push('scripts')
  <script>
    window.LARAVEL_RESUME = {
      id: {{ $resume->id }},
      title: @json($resume->title),
      template: @json($resume->template),
      color: @json($resume->color),
      data: @json($resume->data ?? new stdClass()),
      section_order: {!! json_encode($resume->section_order ?? ['profile', 'experience', 'education', 'skills', 'projects', 'certificates', 'languages', 'hobbies']) !!},
      updated_at: @json($resume->updated_at)
    };
    window.SAVE_URL = "{{ route('resumes.update', $resume) }}";
    window.PHOTO_URL = "{{ route('resumes.photo', $resume) }}";
    window.EXPORT_PDF_URL = "{{ route('resumes.export.pdf', $resume) }}";
    window.CSRF_TOKEN = "{{ csrf_token() }}";
    window.IS_USER_PRO = @json(auth()->user()?->isPro() || auth()->user()?->isAdmin() ? true : false);
    window.UNLOCKED_TEMPLATES = @json(auth()->user()?->unlocked_template_slugs ?? []);
  </script>
  <script src="{{ asset('js/editor.js?v=auth1') }}"></script>
  <script>
    // Wire up Laravel backend auto-saving
    (function () {
      let saveTimer = null;
      const statusEl = document.getElementById('saveStatus');

      window.saveToLaravel = function () {
        if (!window.currentResume) return;
        if (statusEl) statusEl.textContent = 'Saving...';

        clearTimeout(saveTimer);
        saveTimer = setTimeout(async () => {
          try {
            const res = await fetch(window.SAVE_URL, {
              method: 'PUT',
              headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': window.CSRF_TOKEN
              },
              body: JSON.stringify({
                title: window.currentResume.title,
                template: window.currentResume.template,
                color: window.currentResume.color,
                data: window.currentResume.data,
                section_order: window.currentResume.section_order
              })
            });
            if (res.ok) {
              if (statusEl) statusEl.textContent = 'Saved';
            } else {
              if (statusEl) statusEl.textContent = 'Error saving';
            }
          } catch (e) {
            if (statusEl) statusEl.textContent = 'Saved locally';
          }
        }, 600);
      };

      // Handle photo upload directly to Laravel storage
      const photoInput = document.getElementById('photoInput');
      if (photoInput) {
        photoInput.addEventListener('change', async (e) => {
          const file = e.target.files && e.target.files[0];
          if (!file) return;

          const formData = new FormData();
          formData.append('photo', file);

          if (statusEl) statusEl.textContent = 'Uploading photo...';

          try {
            const res = await fetch(window.PHOTO_URL, {
              method: 'POST',
              headers: {
                'X-CSRF-TOKEN': window.CSRF_TOKEN,
                'Accept': 'application/json'
              },
              body: formData
            });
            const data = await res.json();
            if (data.success && data.url) {
              if (window.currentResume && window.currentResume.data) {
                window.currentResume.data.personal.photo = data.url;
                if (typeof window.renderAll === 'function') window.renderAll();
              }
              if (statusEl) statusEl.textContent = 'Saved';
            }
          } catch (err) {
            console.error('Photo upload failed', err);
          }
        });
      }
    })();
  </script>
@endpush