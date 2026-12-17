@extends('layouts.editor')

@section('title', ($coverLetter->title ?? 'Cover Letter Builder') . ' — NootaResume')

@section('content')
  <header class="editor-topbar">
    <a href="{{ auth()->check() ? route('cover-letters.index') : route('home') }}" class="btn btn-ghost btn-sm">
      <x-icon name="nav-arrow-left" size="14" style="margin-right: 4px;" />
      Back
    </a>
    <input class="title-input" id="docTitleInput" value="{{ $coverLetter->title ?? 'Cover Letter' }}" aria-label="Cover letter name" autocomplete="off">
    <span class="save-status" id="docSaveStatus">{{ $coverLetter ? 'Saved' : 'Draft' }}</span>

    <div class="spacer"></div>
    <div class="editor-topbar-actions">
      <button type="button" class="btn btn-secondary btn-sm mobile-only" id="toggleDocPreview">Preview</button>

      @guest
        <a href="{{ route('register') }}" class="btn btn-secondary btn-sm">Save to account</a>
      @endguest

      <button type="button" class="btn btn-primary btn-sm" id="downloadDocPdfBtn" style="display: inline-flex; align-items: center; gap: 6px;">
        <x-icon name="download" size="14" />
        <span>Download PDF</span>
      </button>
    </div>
  </header>

  <div class="editor">
    <aside class="editor-panel">
      <nav class="tabs" role="tablist">
        <button class="tab is-active" role="tab" data-tab="sender">
          <x-icon name="profile-circle" size="18" class="tab-icon" />
          <span>Sender</span>
        </button>
        <button class="tab" role="tab" data-tab="recipient">
          <x-icon name="building" size="18" class="tab-icon" />
          <span>Recipient</span>
        </button>
        <button class="tab" role="tab" data-tab="letter">
          <x-icon name="mail" size="18" class="tab-icon" />
          <span>Letter</span>
        </button>
        <button class="tab" role="tab" data-tab="design">
          <x-icon name="palette" size="18" class="tab-icon" />
          <span>Design</span>
        </button>
      </nav>

      <div class="panel-scroll">
        <!-- Sender -->
        <section class="panel" data-panel="sender">
          <h2>Sender details</h2>
          <p>Your contact information displayed in the header.</p>
          <div class="form">
            <div class="grid-2">
              <div class="field">
                <label for="sFullName">Full name</label>
                <input id="sFullName" data-bind="sender.fullName">
              </div>
              <div class="field">
                <label for="sJobTitle">Job title</label>
                <input id="sJobTitle" data-bind="sender.jobTitle" placeholder="e.g. Product Designer">
              </div>
              <div class="field">
                <label for="sEmail">Email</label>
                <input id="sEmail" type="email" data-bind="sender.email">
              </div>
              <div class="field">
                <label for="sPhone">Phone</label>
                <input id="sPhone" type="tel" data-bind="sender.phone">
              </div>
              <div class="field">
                <label for="sLocation">Location</label>
                <input id="sLocation" data-bind="sender.location" placeholder="City, State">
              </div>
              <div class="field">
                <label for="sWebsite">Website / LinkedIn</label>
                <input id="sWebsite" data-bind="sender.website">
              </div>
            </div>
          </div>
        </section>

        <!-- Recipient -->
        <section class="panel" data-panel="recipient" hidden>
          <h2>Recipient details</h2>
          <p>Who this cover letter is addressed to.</p>
          <div class="form">
            <div class="grid-2">
              <div class="field">
                <label for="rName">Recipient name</label>
                <input id="rName" data-bind="recipient.name" placeholder="Hiring Manager or Jane Doe">
              </div>
              <div class="field">
                <label for="rTitle">Recipient title</label>
                <input id="rTitle" data-bind="recipient.title" placeholder="e.g. Engineering Director">
              </div>
              <div class="field">
                <label for="rCompany">Company name</label>
                <input id="rCompany" data-bind="recipient.company" placeholder="e.g. Acme Corp">
              </div>
              <div class="field">
                <label for="lDate">Date</label>
                <input id="lDate" type="date" data-bind="letter.date">
              </div>
            </div>
            <div class="field">
              <label for="rAddress">Company address</label>
              <textarea id="rAddress" rows="2" data-bind="recipient.address" placeholder="Street, City, Postal Code"></textarea>
            </div>
          </div>
        </section>

        <!-- Letter Content -->
        <section class="panel" data-panel="letter" hidden>
          <h2>Letter content</h2>
          <p>Write a tailored opening, body paragraphs, and sign-off.</p>
          <div class="form">
            <div class="grid-2">
              <div class="field">
                <label for="lSubject">Subject / Reference</label>
                <input id="lSubject" data-bind="letter.subject" placeholder="Application for ...">
              </div>
              <div class="field">
                <label for="lSalutation">Salutation</label>
                <input id="lSalutation" data-bind="letter.salutation" placeholder="Dear Hiring Manager,">
              </div>
            </div>
            <div class="field">
              <label for="lOpening">Opening paragraph</label>
              <textarea id="lOpening" rows="3" data-bind="letter.opening"></textarea>
            </div>
            <div class="field">
              <label for="lBody">Main body paragraphs</label>
              <textarea id="lBody" rows="6" data-bind="letter.body"></textarea>
            </div>
            <div class="field">
              <label for="lClosing">Closing paragraph</label>
              <textarea id="lClosing" rows="3" data-bind="letter.closing"></textarea>
            </div>
            <div class="grid-2">
              <div class="field">
                <label for="lSignOff">Sign-off</label>
                <input id="lSignOff" data-bind="letter.signOff" placeholder="Sincerely,">
              </div>
              <div class="field">
                <label for="lSigName">Signature name</label>
                <input id="lSigName" data-bind="letter.signatureName">
              </div>
            </div>
          </div>
        </section>

        <!-- Design -->
        <section class="panel" data-panel="design" hidden>
          <h2>Design &amp; styling</h2>
          <p>Pick a layout and accent color for your cover letter.</p>
          <div class="panel-group">
            <h3>Template</h3>
            <div id="docTemplatePicker" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 10px;"></div>
          </div>
          <div class="panel-group">
            <h3>Accent color</h3>
            <div id="docSwatches" class="swatches"></div>
          </div>
        </section>
      </div>
    </aside>

    <section class="editor-preview" id="docPreviewPane">
      <div class="preview-frame" id="docPreviewFrame"></div>
    </section>
  </div>
@endsection

@push('scripts')
  <script src="{{ asset('js/documents.js') }}"></script>
  <script>
    (function () {
      const {
        PAGE_WIDTH,
        COLORS,
        COVER_LETTER_TEMPLATES,
        defaultCoverLetterData,
        renderCoverLetter,
      } = window.CVDocs;

      const saveUrl = @json($coverLetter ? route('cover-letters.update', $coverLetter) : null);
      const exportUrl = @json($coverLetter ? route('cover-letters.export.pdf', $coverLetter) : route('cover-letters.export-guest.pdf'));
      const isGuest = @json(!$coverLetter);
      const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

      const state = {
        title: @json($coverLetter->title ?? 'Cover Letter'),
        template: @json($initialTemplate ?? 'classic'),
        color: @json($initialColor ?? '#18181b'),
        data: Object.assign(defaultCoverLetterData(), @json($coverLetter?->data ?? new stdClass())),
      };

      const titleInput = document.getElementById('docTitleInput');
      const saveStatus = document.getElementById('docSaveStatus');
      const previewPane = document.getElementById('docPreviewPane');
      const previewFrame = document.getElementById('docPreviewFrame');
      const templatePicker = document.getElementById('docTemplatePicker');
      const swatchesEl = document.getElementById('docSwatches');
      const downloadBtn = document.getElementById('downloadDocPdfBtn');
      const togglePreviewBtn = document.getElementById('toggleDocPreview');

      function getPath(path) {
        return path.split('.').reduce((acc, part) => (acc ? acc[part] : ''), state.data);
      }

      function setPath(path, val) {
        const parts = path.split('.');
        let cur = state.data;
        for (let i = 0; i < parts.length - 1; i++) {
          if (!cur[parts[i]] || typeof cur[parts[i]] !== 'object') cur[parts[i]] = {};
          cur = cur[parts[i]];
        }
        cur[parts[parts.length - 1]] = val;
      }

      function fitPreview() {
        const page = previewFrame.firstElementChild;
        if (!page) return;
        const style = getComputedStyle(previewPane);
        const available = previewPane.clientWidth - parseFloat(style.paddingLeft) - parseFloat(style.paddingRight);
        if (available <= 0) return;
        const scale = Math.min(1, available / PAGE_WIDTH);
        page.style.transformOrigin = 'top left';
        page.style.transform = `scale(${scale})`;
        previewFrame.style.width = `${PAGE_WIDTH * scale}px`;
        previewFrame.style.height = `${page.offsetHeight * scale}px`;
      }

      function renderPreview() {
        previewFrame.innerHTML = renderCoverLetter(state.data, state.template, state.color);
        const page = previewFrame.firstElementChild;
        if (page) {
          page.style.boxShadow = '0 12px 32px rgba(15, 23, 42, 0.12)';
          page.style.borderRadius = '4px';
        }
        fitPreview();
      }

      function renderDesign() {
        templatePicker.innerHTML = COVER_LETTER_TEMPLATES.map((t) => {
          const active = t.id === state.template;
          return `
            <button type="button" data-tpl="${t.id}" style="text-align:left;padding:10px 12px;border-radius:10px;border:${active ? '2px solid #18181b' : '1px solid #e4e4e7'};background:${active ? '#f4f4f5' : '#ffffff'};cursor:pointer;">
              <div style="font-size:13px;font-weight:700;color:#18181b;">${t.name}</div>
              <div style="font-size:11.5px;color:#71717a;margin-top:2px;line-height:1.35;">${t.description}</div>
            </button>`;
        }).join('');

        swatchesEl.innerHTML = COLORS.map((c) => {
          const active = c.toLowerCase() === String(state.color).toLowerCase();
          return `<button type="button" class="swatch ${active ? 'is-active' : ''}" data-color="${c}" style="background:${c};width:28px;height:28px;border-radius:50%;border:${active ? '2px solid #18181b' : '1px solid rgba(0,0,0,0.15)'};outline:${active ? '2px solid #fff' : 'none'};outline-offset:-3px;cursor:pointer;" aria-label="Color ${c}"></button>`;
        }).join('');
      }

      let saveTimer = null;
      function saveNow() {
        clearTimeout(saveTimer);
        if (!saveUrl) {
          try { localStorage.setItem('nootaresume_guest_cover_letter', JSON.stringify(state)); } catch {}
          if (saveStatus) saveStatus.textContent = 'Saved locally';
          return Promise.resolve();
        }
        return fetch(saveUrl, {
          method: 'PUT',
          headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
          body: JSON.stringify(state),
        }).then(() => {
          if (saveStatus) saveStatus.textContent = 'Saved';
        }).catch(() => {
          if (saveStatus) saveStatus.textContent = 'Error saving';
        });
      }

      function markChanged() {
        renderPreview();
        if (saveStatus) saveStatus.textContent = 'Saving...';
        clearTimeout(saveTimer);
        saveTimer = setTimeout(saveNow, 500);
      }

      // Bind inputs
      document.querySelectorAll('[data-bind]').forEach((input) => {
        input.value = getPath(input.dataset.bind) || '';
        input.addEventListener('input', () => {
          setPath(input.dataset.bind, input.value);
          markChanged();
        });
      });

      titleInput.addEventListener('input', () => {
        state.title = titleInput.value.trim() || 'Cover Letter';
        markChanged();
      });

      // Tabs
      document.querySelectorAll('.tab[data-tab]').forEach((tab) => {
        tab.addEventListener('click', () => {
          document.querySelectorAll('.tab[data-tab]').forEach((t) => t.classList.toggle('is-active', t === tab));
          document.querySelectorAll('.panel[data-panel]').forEach((p) => {
            p.hidden = p.dataset.panel !== tab.dataset.tab;
          });
        });
      });

      templatePicker.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-tpl]');
        if (!btn) return;
        state.template = btn.dataset.tpl;
        renderDesign();
        markChanged();
      });

      swatchesEl.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-color]');
        if (!btn) return;
        state.color = btn.dataset.color;
        renderDesign();
        markChanged();
      });

      if (togglePreviewBtn) {
        togglePreviewBtn.addEventListener('click', () => {
          const showing = document.body.classList.toggle('is-previewing');
          togglePreviewBtn.textContent = showing ? 'Edit' : 'Preview';
          requestAnimationFrame(fitPreview);
        });
      }

      downloadBtn.addEventListener('click', async () => {
        if (window.HLoader) HLoader.show('Generating Cover Letter PDF...', false);
        try {
          await saveNow();
          const res = isGuest
            ? await fetch(exportUrl, {
                method: 'POST',
                headers: {
                  'Content-Type': 'application/json',
                  'Accept': 'application/pdf',
                  'X-Requested-With': 'XMLHttpRequest',
                  'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify(state),
              })
            : await fetch(exportUrl, {
                method: 'GET',
                headers: {
                  'Accept': 'application/pdf',
                  'X-Requested-With': 'XMLHttpRequest'
                }
              });

          if (res.status === 401 || res.redirected) {
            try {
              localStorage.setItem('nootaresume_guest_cover_letter', JSON.stringify(state));
            } catch {}
            window.location.href = (res.redirected && res.url)
              ? res.url
              : ('/login?redirect=' + encodeURIComponent(window.location.href));
            return;
          }

          const contentType = (res.headers.get('content-type') || '').toLowerCase();
          if (!res.ok || !contentType.includes('application/pdf')) throw new Error('PDF export failed');
          const blob = await res.blob();
          const url = URL.createObjectURL(blob);
          const a = document.createElement('a');
          const safe = (state.title || 'cover-letter').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') || 'cover-letter';
          a.href = url;
          a.download = `${safe}.pdf`;
          document.body.appendChild(a);
          a.click();
          document.body.removeChild(a);
          setTimeout(() => URL.revokeObjectURL(url), 1000);
        } catch (err) {
          alert('Could not generate PDF right now. Please try again.');
        } finally {
          if (window.HLoader) HLoader.hide();
        }
      });

      window.addEventListener('resize', fitPreview);
      renderDesign();
      renderPreview();
      if (window.HLoader) HLoader.hide();
    })();
  </script>
@endpush

