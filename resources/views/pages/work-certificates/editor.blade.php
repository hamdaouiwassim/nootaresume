@extends('layouts.editor')

@section('title', ($certificate->title ?? 'Work Certificate Builder') . ' — NootaResume')

@section('content')
  <header class="editor-topbar">
    <a href="{{ auth()->check() ? route('work-certificates.index') : route('home') }}" class="btn btn-ghost btn-sm">
      <x-icon name="nav-arrow-left" size="14" style="margin-right: 4px;" />
      Back
    </a>
    <input class="title-input" id="docTitleInput" value="{{ $certificate->title ?? 'Employment Certificate' }}" aria-label="Certificate name" autocomplete="off">
    <span class="save-status" id="docSaveStatus">{{ $certificate ? 'Saved' : 'Draft' }}</span>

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
        <button class="tab is-active" role="tab" data-tab="company">
          <x-icon name="building" size="18" class="tab-icon" />
          <span>Company</span>
        </button>
        <button class="tab" role="tab" data-tab="employee">
          <x-icon name="profile-circle" size="18" class="tab-icon" />
          <span>Employee</span>
        </button>
        <button class="tab" role="tab" data-tab="details">
          <x-icon name="badge-check" size="18" class="tab-icon" />
          <span>Certificate</span>
        </button>
        <button class="tab" role="tab" data-tab="design">
          <x-icon name="palette" size="18" class="tab-icon" />
          <span>Sign &amp; Design</span>
        </button>
      </nav>

      <div class="panel-scroll">
        <!-- Company -->
        <section class="panel" data-panel="company">
          <h2>Issuing company</h2>
          <p>Organization details and optional letterhead logo.</p>
          <div class="form">
            <div class="photo-field" style="margin-bottom: 14px;">
              <div class="photo-preview" id="logoPreview" style="background-size: contain; background-repeat: no-repeat; background-position: center;"></div>
              <div>
                <span class="label">Company logo (optional)</span>
                <p class="field-hint">Displayed cleanly on your certificate letterhead.</p>
                <div class="photo-actions">
                  <label class="btn btn-secondary btn-sm">
                    <span id="logoBtnLabel">Upload logo</span>
                    <input type="file" id="logoFileInput" accept="image/png, image/jpeg, image/webp" hidden>
                  </label>
                  <button type="button" class="btn btn-ghost btn-sm" id="logoRemoveBtn" hidden>Remove</button>
                </div>
              </div>
            </div>

            <div class="grid-2">
              <div class="field">
                <label for="cName">Company name</label>
                <input id="cName" data-bind="company.name">
              </div>
              <div class="field">
                <label for="cTagline">Tagline / Industry</label>
                <input id="cTagline" data-bind="company.tagline" placeholder="e.g. Enterprise Software">
              </div>
              <div class="field">
                <label for="cEmail">HR / Contact email</label>
                <input id="cEmail" type="email" data-bind="company.email">
              </div>
              <div class="field">
                <label for="cPhone">Phone</label>
                <input id="cPhone" type="tel" data-bind="company.phone">
              </div>
              <div class="field">
                <label for="cWebsite">Website</label>
                <input id="cWebsite" data-bind="company.website">
              </div>
              <div class="field">
                <label for="cAddress">Company address</label>
                <input id="cAddress" data-bind="company.address">
              </div>
            </div>
          </div>
        </section>

        <!-- Employee -->
        <section class="panel" data-panel="employee" hidden>
          <h2>Employee &amp; tenure</h2>
          <p>Who is being certified and their role details.</p>
          <div class="form">
            <div class="grid-2">
              <div class="field">
                <label for="eFullName">Employee full name</label>
                <input id="eFullName" data-bind="employee.fullName">
              </div>
              <div class="field">
                <label for="eEmployeeId">Employee ID (optional)</label>
                <input id="eEmployeeId" data-bind="employee.employeeId" placeholder="EMP-1084">
              </div>
              <div class="field">
                <label for="eJobTitle">Job title / Role</label>
                <input id="eJobTitle" data-bind="employee.jobTitle">
              </div>
              <div class="field">
                <label for="eDepartment">Department</label>
                <input id="eDepartment" data-bind="employee.department">
              </div>
              <div class="field">
                <label for="eType">Employment type</label>
                <select id="eType" data-bind="employee.employmentType" style="width: 100%; padding: 9px 12px; border: 1px solid var(--border-strong); border-radius: 8px; background: var(--surface); font: inherit;">
                  <option value="Full-Time">Full-Time</option>
                  <option value="Part-Time">Part-Time</option>
                  <option value="Contract">Contract</option>
                  <option value="Internship">Internship</option>
                </select>
              </div>
              <div class="field">
                <label for="eStart">Start date</label>
                <input id="eStart" type="date" data-bind="employee.startDate">
              </div>
              <div class="field">
                <label for="eEnd">End date</label>
                <input id="eEnd" type="date" data-bind="employee.endDate">
              </div>
              <div class="field" style="display: flex; align-items: flex-end; padding-bottom: 8px;">
                <label style="display: inline-flex; align-items: center; gap: 8px; cursor: pointer; font-weight: 500;">
                  <input type="checkbox" id="eIsCurrent" style="width: auto;">
                  <span>Currently employed here</span>
                </label>
              </div>
            </div>
          </div>
        </section>

        <!-- Certificate Details -->
        <section class="panel" data-panel="details" hidden>
          <h2>Certificate statement</h2>
          <p>Reference details, duties, and performance endorsement.</p>
          <div class="form">
            <div class="grid-2">
              <div class="field">
                <label for="certTitle">Document heading</label>
                <input id="certTitle" data-bind="certificate.documentTitle" placeholder="Certificate of Employment">
              </div>
              <div class="field">
                <label for="certRef">Reference number</label>
                <input id="certRef" data-bind="certificate.referenceNumber" placeholder="CERT-2026-0418">
              </div>
              <div class="field">
                <label for="certDate">Issue date</label>
                <input id="certDate" type="date" data-bind="certificate.issueDate">
              </div>
              <div class="field">
                <label for="certLoc">Issue city / place</label>
                <input id="certLoc" data-bind="certificate.issueLocation" placeholder="e.g. New York, NY">
              </div>
            </div>
            <div class="field">
              <label for="certIntro">Opening salutation</label>
              <input id="certIntro" data-bind="certificate.introStatement" placeholder="To Whom It May Concern,">
            </div>
            <div class="field">
              <label for="eResp">Key responsibilities</label>
              <textarea id="eResp" rows="4" data-bind="employee.responsibilities"></textarea>
            </div>
            <div class="field">
              <label for="eCommend">Performance commendation</label>
              <textarea id="eCommend" rows="3" data-bind="employee.commendation"></textarea>
            </div>
            <div class="field">
              <label for="eClosing">Closing disclaimer / note</label>
              <textarea id="eClosing" rows="2" data-bind="employee.closingNote"></textarea>
            </div>
          </div>
        </section>

        <!-- Signatory & Design -->
        <section class="panel" data-panel="design" hidden>
          <h2>Signatory &amp; design</h2>
          <p>Customize the signing officer, official stamp label, template, and color.</p>
          <div class="form" style="margin-bottom: 20px;">
            <div class="grid-2">
              <div class="field">
                <label for="sigName">Signatory name</label>
                <input id="sigName" data-bind="signatory.name">
              </div>
              <div class="field">
                <label for="sigTitle">Signatory title</label>
                <input id="sigTitle" data-bind="signatory.title">
              </div>
            </div>
            <div class="field">
              <label for="sigStamp">Official stamp / seal label (leave blank to hide)</label>
              <input id="sigStamp" data-bind="signatory.stampLabel" placeholder="OFFICIAL HR VERIFIED">
            </div>
          </div>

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
        WORK_CERTIFICATE_TEMPLATES,
        defaultWorkCertificateData,
        renderWorkCertificate,
      } = window.CVDocs;

      const saveUrl = @json($certificate ? route('work-certificates.update', $certificate) : null);
      const exportUrl = @json($certificate ? route('work-certificates.export.pdf', $certificate) : route('work-certificates.export-guest.pdf'));
      const isGuest = @json(!$certificate);
      const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

      const state = {
        title: @json($certificate->title ?? 'Employment Certificate'),
        template: @json($initialTemplate ?? 'official'),
        color: @json($initialColor ?? '#18181b'),
        data: Object.assign(defaultWorkCertificateData(), @json($certificate?->data ?? new stdClass())),
      };

      const titleInput = document.getElementById('docTitleInput');
      const saveStatus = document.getElementById('docSaveStatus');
      const previewPane = document.getElementById('docPreviewPane');
      const previewFrame = document.getElementById('docPreviewFrame');
      const templatePicker = document.getElementById('docTemplatePicker');
      const swatchesEl = document.getElementById('docSwatches');
      const downloadBtn = document.getElementById('downloadDocPdfBtn');
      const togglePreviewBtn = document.getElementById('toggleDocPreview');
      const isCurrentCb = document.getElementById('eIsCurrent');
      const endDateInput = document.getElementById('eEnd');
      const logoPreview = document.getElementById('logoPreview');
      const logoFileInput = document.getElementById('logoFileInput');
      const logoRemoveBtn = document.getElementById('logoRemoveBtn');
      const logoBtnLabel = document.getElementById('logoBtnLabel');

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

      function drawLogo() {
        const logo = state.data.company?.logo || '';
        logoPreview.style.backgroundImage = logo ? `url("${logo}")` : '';
        logoRemoveBtn.hidden = !logo;
        logoBtnLabel.textContent = logo ? 'Change logo' : 'Upload logo';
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
        previewFrame.innerHTML = renderWorkCertificate(state.data, state.template, state.color);
        const page = previewFrame.firstElementChild;
        if (page) {
          page.style.boxShadow = '0 12px 32px rgba(15, 23, 42, 0.12)';
          page.style.borderRadius = '4px';
        }
        fitPreview();
      }

      function renderDesign() {
        templatePicker.innerHTML = WORK_CERTIFICATE_TEMPLATES.map((t) => {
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
          try { localStorage.setItem('nootaresume_guest_work_certificate', JSON.stringify(state)); } catch {}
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

      document.querySelectorAll('[data-bind]').forEach((input) => {
        input.value = getPath(input.dataset.bind) || '';
        const eventName = input.tagName === 'SELECT' ? 'change' : 'input';
        input.addEventListener(eventName, () => {
          setPath(input.dataset.bind, input.value);
          markChanged();
        });
      });

      if (isCurrentCb) {
        isCurrentCb.checked = Boolean(state.data.employee?.isCurrent);
        if (endDateInput) endDateInput.disabled = isCurrentCb.checked;
        isCurrentCb.addEventListener('change', () => {
          setPath('employee.isCurrent', isCurrentCb.checked);
          if (endDateInput) endDateInput.disabled = isCurrentCb.checked;
          markChanged();
        });
      }

      titleInput.addEventListener('input', () => {
        state.title = titleInput.value.trim() || 'Employment Certificate';
        markChanged();
      });

      logoFileInput.addEventListener('change', () => {
        const file = logoFileInput.files[0];
        logoFileInput.value = '';
        if (!file) return;
        const reader = new FileReader();
        reader.onload = () => {
          setPath('company.logo', String(reader.result || ''));
          drawLogo();
          markChanged();
        };
        reader.readAsDataURL(file);
      });

      logoRemoveBtn.addEventListener('click', () => {
        setPath('company.logo', '');
        drawLogo();
        markChanged();
      });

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
        if (window.HLoader) HLoader.show('Generating Work Certificate PDF...', false);
        try {
          await saveNow();
          const res = isGuest
            ? await fetch(exportUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/pdf', 'X-CSRF-TOKEN': csrfToken },
                body: JSON.stringify(state),
              })
            : await fetch(exportUrl, { method: 'GET', headers: { 'Accept': 'application/pdf' } });

          if (!res.ok) throw new Error('PDF export failed');
          const blob = await res.blob();
          const url = URL.createObjectURL(blob);
          const a = document.createElement('a');
          const safe = (state.title || 'work-certificate').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') || 'work-certificate';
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
      drawLogo();
      renderDesign();
      renderPreview();
      if (window.HLoader) HLoader.hide();
    })();
  </script>
@endpush

