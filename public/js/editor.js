/*
 * Resume editor: form on the left, live preview on the right, autosave.
 */
(function () {
  const { Auth, Resumes, utils } = window.CVM;
  const { render, paginate, mountThumb, colorsFor, TEMPLATES, PAGE_WIDTH, PAGE_HEIGHT } = window.CVRender;
  const esc = utils.escapeHtml;

  let resume;
  if (window.LARAVEL_RESUME) {
    resume = window.LARAVEL_RESUME;
  } else {
    const user = Auth ? Auth.current() : null;
    resume = Resumes.get(new URLSearchParams(location.search).get('id'), user ? user.id : null);
  }

  if (!resume) {
    resume = {
      id: 'guest',
      title: 'Untitled Resume',
      template: new URLSearchParams(location.search).get('template') || 'classic',
      color: new URLSearchParams(location.search).get('color') || '#3b82f6',
      data: window.CVM ? window.CVM.emptyData() : {}
    };
  }

  window.currentResume = resume;
  const base = window.CVM ? window.CVM.emptyData() : {};
  resume.data = { ...base, ...resume.data, personal: { ...(base.personal || {}), ...(resume.data?.personal || {}) } };
  const data = resume.data;

  const el = {
    title: document.getElementById('titleInput'),
    status: document.getElementById('saveStatus'),
    panelScroll: document.getElementById('panelScroll'),
    previewPane: document.getElementById('previewPane'),
    frame: document.getElementById('previewFrame'),
    picker: document.getElementById('templatePicker'),
    swatches: document.getElementById('swatches'),
    prev: document.getElementById('prevTab'),
    next: document.getElementById('nextTab'),
    togglePreview: document.getElementById('togglePreview'),
  };

  /* ---------- Saving ---------- */

  let saveTimer = null;

  function save() {
    clearTimeout(saveTimer);
    saveTimer = null;
    if (window.SAVE_URL) {
      return fetch(window.SAVE_URL, {
        method: 'PUT',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': window.CSRF_TOKEN || ''
        },
        body: JSON.stringify({
          title: resume.title,
          template: resume.template,
          color: resume.color,
          section_order: resume.section_order || null,
          data: { ...(resume.data || {}), pageBreaks: resume.pageBreaks || [] }
        })
      }).then(() => {
        if (el.status) el.status.textContent = 'Saved';
      }).catch(() => {
        Resumes.save(resume);
        if (el.status) el.status.textContent = 'Saved';
      });
    }
    Resumes.save(resume);
    if (el.status) el.status.textContent = 'Saved';
    return Promise.resolve();
  }

  function changed() {
    schedulePreview();
    if (el.status) el.status.textContent = 'Saving…';
    clearTimeout(saveTimer);
    saveTimer = setTimeout(save, 500);
  }

  window.addEventListener('beforeunload', () => { if (saveTimer) save(); });

  /* ---------- Preview ---------- */

  let previewFrame = 0;

  function schedulePreview() {
    cancelAnimationFrame(previewFrame);
    previewFrame = requestAnimationFrame(renderPreview);
  }

  let pageCount = 1;

  function renderPreview() {
    el.frame.innerHTML = render(data, resume.template, resume.color);
    pageCount = paginate(el.frame.firstElementChild, resume.pageBreaks || []);
    fitPreview();
    updatePageNotice();
    if (typeof updateAtsScore === 'function') updateAtsScore();
  }

  function fitPreview() {
    const page = el.frame.firstElementChild;
    if (!page) return;
    const style = getComputedStyle(el.previewPane);
    const available = el.previewPane.clientWidth - parseFloat(style.paddingLeft) - parseFloat(style.paddingRight);
    if (available <= 0) return;
    const scale = Math.min(1, available / PAGE_WIDTH);
    page.style.transform = `scale(${scale})`;
    el.frame.style.width = `${PAGE_WIDTH * scale}px`;
    el.frame.style.height = `${page.offsetHeight * scale}px`;

    // Dashed line where each new page starts (not printed)
    el.frame.querySelectorAll('.page-break').forEach((marker) => marker.remove());
    for (let n = 2; n <= pageCount; n++) {
      el.frame.insertAdjacentHTML('beforeend',
        `<div class="page-break" style="top:${(n - 1) * PAGE_HEIGHT * scale}px"><span>Page ${n}</span></div>`);
    }
  }

  /* ---------- Page breaks (shown only when the resume is longer than one page) ---------- */

  const pageNotice = document.getElementById('pageNotice');
  const pageBreaksButton = document.getElementById('pageBreaksButton');
  const pageBreaksMenu = document.getElementById('pageBreaksMenu');
  const pageBreaksList = document.getElementById('pageBreaksList');

  function updatePageNotice() {
    pageNotice.hidden = pageCount <= 1;
    if (pageCount <= 1) {
      setMenuOpen(false);
      return;
    }
    document.getElementById('pageCount').textContent = `Your resume is ${pageCount} pages.`;

    const breaks = resume.pageBreaks || [];
    const sections = Array.from(el.frame.querySelectorAll('.cv-section[data-section]'));
    pageBreaksList.innerHTML = sections.map((section) => {
      const key = section.dataset.section;
      const heading = section.querySelector('.cv-h');
      const label = heading ? heading.textContent : (key ? key.charAt(0).toUpperCase() + key.slice(1) : 'Section');
      return `
        <label class="checkbox">
          <input type="checkbox" value="${esc(key)}" ${breaks.includes(key) ? 'checked' : ''}> ${esc(label)}
        </label>`;
    }).join('');
  }

  function setMenuOpen(open) {
    pageBreaksMenu.hidden = !open;
    pageBreaksButton.setAttribute('aria-expanded', String(open));
  }

  pageBreaksButton.addEventListener('click', () => setMenuOpen(pageBreaksMenu.hidden));

  pageBreaksList.addEventListener('change', (event) => {
    const key = event.target.value;
    const breaks = new Set(resume.pageBreaks || []);
    if (event.target.checked) breaks.add(key);
    else breaks.delete(key);
    resume.pageBreaks = Array.from(breaks);
    changed();
  });

  document.addEventListener('click', (event) => {
    if (!pageBreaksMenu.hidden && !pageNotice.contains(event.target)) setMenuOpen(false);
  });

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && !pageBreaksMenu.hidden) {
      setMenuOpen(false);
      pageBreaksButton.focus();
    }
  });

  window.addEventListener('resize', fitPreview);

  /* ---------- Tabs ---------- */

  const tabs = Array.from(document.querySelectorAll('[data-tab]'));
  const panels = Array.from(document.querySelectorAll('[data-panel]'));
  let tabIndex = 0;

  function showTab(index) {
    tabIndex = index;
    const name = tabs[index].dataset.tab;
    tabs.forEach((t, i) => {
      t.setAttribute('aria-selected', String(i === index));
      t.classList.toggle('is-active', i === index);
    });
    panels.forEach((p) => { p.hidden = p.dataset.panel !== name; });

    el.prev.style.visibility = index === 0 ? 'hidden' : 'visible';
    el.next.textContent = index === tabs.length - 1 ? 'Download PDF' : `Next: ${tabs[index + 1].textContent}`;
    el.panelScroll.scrollTop = 0;

    if (name === 'design') renderDesign();
  }

  tabs.forEach((tab, i) => tab.addEventListener('click', () => showTab(i)));
  el.prev.addEventListener('click', () => showTab(Math.max(0, tabIndex - 1)));
  el.next.addEventListener('click', () => {
    if (tabIndex === tabs.length - 1) download();
    else showTab(tabIndex + 1);
  });

  /* ---------- Simple bound fields ---------- */

  function getPath(path) {
    return path.split('.').reduce((obj, key) => (obj == null ? obj : obj[key]), data);
  }

  function setPath(path, value) {
    const keys = path.split('.');
    const last = keys.pop();
    keys.reduce((obj, key) => obj[key], data)[last] = value;
  }

  document.querySelectorAll('[data-panel="details"] [data-bind]').forEach((input) => {
    input.value = getPath(input.dataset.bind) || '';
  });

  el.panelScroll.addEventListener('input', (event) => {
    const input = event.target;
    if (!input.dataset.bind) return;
    setPath(input.dataset.bind, input.value);
    const entry = input.closest('.entry');
    if (entry) updateEntrySummary(entry);
    changed();
  });

  /* ---------- Experience & education ---------- */

  const LISTS = {
    experience: {
      blank: () => ({ role: '', company: '', location: '', start: '', end: '', description: '' }),
      title: (e) => e.role || 'New position',
      sub: (e) => e.company,
      fields: [
        { key: 'role', label: 'Job title' },
        { key: 'company', label: 'Company' },
        { key: 'start', label: 'Start date', placeholder: 'e.g. Jan 2022' },
        { key: 'end', label: 'End date', placeholder: 'Present' },
        { key: 'location', label: 'Location', wide: true },
        { key: 'description', label: 'Description', type: 'textarea', wide: true, placeholder: 'One achievement per line' },
      ],
    },
    education: {
      blank: () => ({ degree: '', school: '', location: '', start: '', end: '', description: '' }),
      title: (e) => e.degree || 'New education',
      sub: (e) => e.school,
      fields: [
        { key: 'degree', label: 'Degree' },
        { key: 'school', label: 'School' },
        { key: 'start', label: 'Start date', placeholder: 'e.g. 2018' },
        { key: 'end', label: 'End date', placeholder: 'e.g. 2022' },
        { key: 'location', label: 'Location', wide: true },
        { key: 'description', label: 'Description', type: 'textarea', wide: true, placeholder: 'Optional: honours, thesis, relevant courses' },
      ],
    },
    projects: {
      blank: () => ({ name: '', role: '', link: '', start: '', end: '', description: '' }),
      title: (e) => e.name || 'New project',
      sub: (e) => e.role || e.link,
      fields: [
        { key: 'name', label: 'Project name' },
        { key: 'role', label: 'Your role', placeholder: 'Optional' },
        { key: 'start', label: 'Start date', placeholder: 'e.g. 2023' },
        { key: 'end', label: 'End date', placeholder: 'Present' },
        { key: 'link', label: 'Link', wide: true, placeholder: 'e.g. github.com/you/project' },
        { key: 'description', label: 'Description', type: 'textarea', wide: true, placeholder: 'What you built and the result. One point per line.' },
      ],
    },
    certificates: {
      blank: () => ({ name: '', issuer: '', date: '', link: '' }),
      title: (e) => e.name || 'New certificate',
      sub: (e) => [e.issuer, e.date].filter(Boolean).join(' · '),
      fields: [
        { key: 'name', label: 'Certificate', wide: true },
        { key: 'issuer', label: 'Issued by' },
        { key: 'date', label: 'Date', placeholder: 'e.g. 2024' },
        { key: 'link', label: 'Credential link', wide: true, placeholder: 'Optional' },
      ],
    },
    socials: {
      blank: () => ({ label: '', url: '' }),
      title: (e) => e.label || 'New link',
      sub: (e) => e.url,
      fields: [
        { key: 'label', label: 'Name', placeholder: 'e.g. LinkedIn' },
        { key: 'url', label: 'URL', placeholder: 'e.g. linkedin.com/in/you' },
      ],
    },
  };

  const openEntries = new WeakSet();

  function fieldHtml(list, index, field, item) {
    const id = `${list}-${index}-${field.key}`;
    const attrs = `id="${id}" data-bind="${list}.${index}.${field.key}" placeholder="${esc(field.placeholder || '')}"`;
    const control = field.type === 'textarea'
      ? `<textarea ${attrs} rows="4">${esc(item[field.key])}</textarea>`
      : `<input ${attrs} value="${esc(item[field.key])}">`;
    return `<div class="field${field.wide ? ' span-2' : ''}"><label for="${id}">${field.label}</label>${control}</div>`;
  }

  function renderList(list) {
    const config = LISTS[list];
    const items = data[list];
    const container = document.querySelector(`[data-list="${list}"]`);

    container.innerHTML = items.map((item, i) => `
      <details class="entry" data-index="${i}" ${openEntries.has(item) ? 'open' : ''}>
        <summary>
          <span class="entry-heading">
            <span class="entry-title"></span>
            <span class="entry-sub"></span>
          </span>
          <span class="entry-toggle"></span>
        </summary>
        <div class="entry-body">
          <div class="grid-2">${config.fields.map((f) => fieldHtml(list, i, f, item)).join('')}</div>
          <div class="entry-tools">
            <button class="btn btn-ghost btn-sm" data-move="-1" ${i === 0 ? 'disabled' : ''}>Move up</button>
            <button class="btn btn-ghost btn-sm" data-move="1" ${i === items.length - 1 ? 'disabled' : ''}>Move down</button>
            <button class="btn btn-danger-ghost btn-sm" data-remove>Remove</button>
          </div>
        </div>
      </details>`).join('');

    container.querySelectorAll('.entry').forEach(updateEntrySummary);
  }

  function updateEntrySummary(entry) {
    const list = entry.closest('[data-list]').dataset.list;
    const item = data[list][Number(entry.dataset.index)];
    entry.querySelector('.entry-title').textContent = LISTS[list].title(item);
    entry.querySelector('.entry-sub').textContent = LISTS[list].sub(item) || '';
  }

  // Remember which entries are expanded across re-renders ('toggle' does not bubble)
  document.addEventListener('toggle', (event) => {
    const entry = event.target;
    if (!entry.classList || !entry.classList.contains('entry')) return;
    const item = data[entry.closest('[data-list]').dataset.list][Number(entry.dataset.index)];
    if (entry.open) openEntries.add(item);
    else openEntries.delete(item);
  }, true);

  el.panelScroll.addEventListener('click', (event) => {
    const add = event.target.closest('[data-add]');
    if (add) {
      const list = add.dataset.add;
      const item = LISTS[list].blank();
      data[list].push(item);
      openEntries.add(item);
      renderList(list);
      changed();
      const entry = document.querySelector(`[data-list="${list}"] .entry:last-child`);
      entry.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
      entry.querySelector('input').focus({ preventScroll: true });
      return;
    }

    const entry = event.target.closest('.entry');
    if (!entry) return;
    const list = entry.closest('[data-list]').dataset.list;
    const index = Number(entry.dataset.index);
    const items = data[list];

    const move = event.target.closest('[data-move]');
    if (move) {
      const target = index + Number(move.dataset.move);
      [items[index], items[target]] = [items[target], items[index]];
      renderList(list);
      changed();
      return;
    }

    if (event.target.closest('[data-remove]')) {
      items.splice(index, 1);
      renderList(list);
      changed();
    }
  });

  /* ---------- Skills & languages ---------- */

  document.querySelectorAll('[data-tags]').forEach((box) => {
    const list = box.dataset.tags;
    const input = box.querySelector('input');

    function draw() {
      box.querySelectorAll('.tag').forEach((t) => t.remove());
      data[list].forEach((value, i) => {
        const tag = document.createElement('span');
        tag.className = 'tag';
        tag.innerHTML = `${esc(value)}<button type="button" data-i="${i}" aria-label="Remove ${esc(value)}">×</button>`;
        box.insertBefore(tag, input);
      });
    }

    function add(text) {
      text.split(',').map((s) => s.trim()).filter(Boolean).forEach((value) => {
        if (!data[list].some((v) => v.toLowerCase() === value.toLowerCase())) data[list].push(value);
      });
      input.value = '';
      draw();
      changed();
    }

    input.addEventListener('keydown', (event) => {
      if (event.isComposing) return;
      if (event.key === 'Enter' || event.key === ',') {
        event.preventDefault();
        if (input.value.trim()) add(input.value);
      } else if (event.key === 'Backspace' && !input.value && data[list].length) {
        data[list].pop();
        draw();
        changed();
      }
    });

    input.addEventListener('blur', () => { if (input.value.trim()) add(input.value); });

    box.addEventListener('click', (event) => {
      const remove = event.target.closest('button[data-i]');
      if (remove) {
        data[list].splice(Number(remove.dataset.i), 1);
        draw();
        changed();
      }
      input.focus();
    });

    draw();
  });

  /* ---------- Design ---------- */

  function isTemplateUnlocked(templateId) {
    const isPro = typeof window.IS_USER_PRO !== 'undefined' ? window.IS_USER_PRO : true;
    const unlocked = Array.isArray(window.UNLOCKED_TEMPLATES) ? window.UNLOCKED_TEMPLATES : [];
    return isPro || templateId === 'classic' || templateId === 'classic-minimal' || unlocked.includes(templateId);
  }

  function renderDesign() {
    el.picker.innerHTML = TEMPLATES.map((t) => {
      const isLocked = !isTemplateUnlocked(t.id);
      return `
      <label class="template-option ${isLocked ? 'is-pro-locked' : ''}" style="position:relative;">
        <input type="radio" name="template" value="${t.id}" ${t.id === resume.template ? 'checked' : ''} ${isLocked ? 'data-locked="true"' : ''}>
        <div data-thumb="${t.id}"></div>
        <div style="display:flex;align-items:center;justify-content:space-between;margin-top:4px;">
          <span>${t.name}</span>
          ${isLocked ? '<span style="background:#fef3c7;color:#92400e;font-size:10px;font-weight:700;padding:1px 5px;border-radius:4px;border:1px solid #fde68a;">PRO</span>' : ''}
        </div>
      </label>`;
    }).join('');
    el.picker.querySelectorAll('[data-thumb]').forEach((thumb) => {
      mountThumb(thumb, data, thumb.dataset.thumb, resume.color);
    });

    const colors = colorsFor(resume.template, resume.color);
    el.swatches.innerHTML = colors.map((color) => `
      <button type="button" class="swatch" style="background:${color}" data-color="${color}"
        aria-label="Accent color ${color}" aria-pressed="${color === resume.color}"></button>`).join('');

    const orderListEl = document.getElementById('sectionOrderList');
    if (orderListEl) {
      const defaultOrder = ['profile', 'experience', 'education', 'skills', 'projects', 'certificates', 'languages', 'hobbies'];
      if (!Array.isArray(resume.section_order) || !resume.section_order.length) {
        resume.section_order = defaultOrder.slice();
      }

      const SECTION_NAMES = {
        profile: 'Profile / Summary',
        experience: 'Work Experience',
        education: 'Education',
        skills: 'Skills',
        projects: 'Projects',
        certificates: 'Certificates',
        languages: 'Languages',
        hobbies: 'Hobbies & Interests'
      };

      orderListEl.innerHTML = resume.section_order.map((key, idx) => {
        const isFirst = idx === 0;
        const isLast = idx === resume.section_order.length - 1;
        const name = SECTION_NAMES[key] || key;
        return `
          <div style="display: flex; align-items: center; justify-content: space-between; padding: 7px 10px; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 13px;">
            <div style="display: flex; align-items: center; gap: 8px;">
              <span style="color: #94a3b8; font-size: 11.5px; font-weight: 600; width: 14px;">${idx + 1}.</span>
              <span style="font-weight: 500; color: #1e293b;">${name}</span>
            </div>
            <div style="display: inline-flex; gap: 4px;">
              <button type="button" class="btn btn-ghost btn-sm" data-move-sec="up" data-idx="${idx}" ${isFirst ? 'disabled style="opacity:0.3;padding:2px 7px;font-size:12px;"' : 'style="padding:2px 7px;font-size:12px;"'} title="Move Up">&uarr;</button>
              <button type="button" class="btn btn-ghost btn-sm" data-move-sec="down" data-idx="${idx}" ${isLast ? 'disabled style="opacity:0.3;padding:2px 7px;font-size:12px;"' : 'style="padding:2px 7px;font-size:12px;"'} title="Move Down">&darr;</button>
            </div>
          </div>
        `;
      }).join('');

      orderListEl.onclick = (e) => {
        const btn = e.target.closest('[data-move-sec]');
        if (!btn || btn.disabled) return;
        const idx = parseInt(btn.dataset.idx, 10);
        const dir = btn.dataset.moveSec;
        const swapIdx = dir === 'up' ? idx - 1 : idx + 1;
        if (swapIdx >= 0 && swapIdx < resume.section_order.length) {
          const temp = resume.section_order[idx];
          resume.section_order[idx] = resume.section_order[swapIdx];
          resume.section_order[swapIdx] = temp;
          renderDesign();
          renderPreview();
          changed();
        }
      };
    }
  }

  const CUSTOM_LABEL_FIELDS = [
    { key: 'profile', label: 'About me / Summary', placeholder: 'About me' },
    { key: 'contact', label: 'Contact heading', placeholder: 'Contact' },
    { key: 'experience', label: 'Experience heading', placeholder: 'Experience' },
    { key: 'education', label: 'Education heading', placeholder: 'Education' },
    { key: 'skills', label: 'Skills heading', placeholder: 'Skills' },
    { key: 'languages', label: 'Languages heading', placeholder: 'Languages' },
    { key: 'projects', label: 'Projects heading', placeholder: 'Projects' },
    { key: 'certificates', label: 'Certificates heading', placeholder: 'Certificates' },
    { key: 'hobbies', label: 'Hobbies / Interests', placeholder: 'Hobbies & Interests' },
    { key: 'email', label: 'Email label', placeholder: 'Email address' },
    { key: 'phone', label: 'Phone label', placeholder: 'Phone number' },
    { key: 'address', label: 'Address / Location label', placeholder: 'Address' },
    { key: 'website', label: 'Website label', placeholder: 'Website' },
    { key: 'present', label: '"Present" date term', placeholder: 'Present' },
  ];

  function renderCustomLabels() {
    const grid = document.getElementById('customLabelsGrid');
    if (!grid) return;

    if (!data.labels || typeof data.labels !== 'object' || Array.isArray(data.labels)) {
      data.labels = {};
    }

    grid.innerHTML = CUSTOM_LABEL_FIELDS.map((f) => {
      const val = data.labels[f.key] || '';
      return `
        <div class="field" style="margin: 0;">
          <label for="lbl_${f.key}" style="font-size: 12px; font-weight: 600; color: #334155;">${esc(f.label)}</label>
          <input id="lbl_${f.key}" type="text" data-label-key="${f.key}" value="${esc(val)}" placeholder="${esc(f.placeholder)}" style="font-size: 13px; padding: 7px 10px;">
        </div>`;
    }).join('');
  }

  const customLabelsGrid = document.getElementById('customLabelsGrid');
  if (customLabelsGrid) {
    customLabelsGrid.addEventListener('input', (event) => {
      const input = event.target.closest('[data-label-key]');
      if (!input) return;
      if (!data.labels || typeof data.labels !== 'object' || Array.isArray(data.labels)) {
        data.labels = {};
      }
      const key = input.dataset.labelKey;
      const val = input.value;
      if (val.trim()) {
        data.labels[key] = val;
      } else {
        delete data.labels[key];
      }
      changed();
    });
  }

  const resetLabelsBtn = document.getElementById('resetLabelsBtn');
  if (resetLabelsBtn) {
    resetLabelsBtn.addEventListener('click', () => {
      data.labels = {};
      renderCustomLabels();
      changed();
    });
  }

  el.picker.addEventListener('change', (event) => {
    const targetVal = event.target.value;
    if (!isTemplateUnlocked(targetVal)) {
      const modal = document.getElementById('proUpgradeModal');
      const nameEl = document.getElementById('proModalTemplateName');
      const closeBtn = document.getElementById('closeProUpgradeModal');
      const selectedTmpl = TEMPLATES.find((t) => t.id === targetVal);

      if (modal) {
        if (nameEl) nameEl.textContent = (selectedTmpl ? selectedTmpl.name : targetVal) + ' Template';
        modal.showModal();
        if (closeBtn) {
          closeBtn.onclick = () => {
            modal.close();
          };
        }
      }
      resume.template = 'classic';
      renderDesign();
      return;
    }
    resume.template = targetVal;
    renderDesign(); // refresh the colors offered for this template
    el.picker.querySelector(`input[value="${resume.template}"]`).focus();
    changed();
  });

  el.swatches.addEventListener('click', (event) => {
    const swatch = event.target.closest('[data-color]');
    if (!swatch) return;
    resume.color = swatch.dataset.color;
    renderDesign();
    changed();
  });

  /* ---------- Photo ---------- */

  const PHOTO_SIZE = 320; // px; keeps the stored image small

  const photoInput = document.getElementById('photoInput');
  const photoPreview = document.getElementById('photoPreview');
  const photoRemove = document.getElementById('photoRemove');

  function drawPhoto() {
    const photo = data.personal.photo;
    photoPreview.style.backgroundImage = photo ? `url("${photo}")` : '';
    photoRemove.hidden = !photo;
    document.getElementById('photoButtonLabel').textContent = photo ? 'Change photo' : 'Upload photo';
  }

  /* Crops the image to a centered square and compresses it to a small JPEG. */
  function processPhoto(file) {
    return new Promise((resolve, reject) => {
      const img = new Image();
      const url = URL.createObjectURL(file);
      img.onload = () => {
        const side = Math.min(img.width, img.height);
        const canvas = document.createElement('canvas');
        canvas.width = canvas.height = PHOTO_SIZE;
        canvas.getContext('2d').drawImage(
          img, (img.width - side) / 2, (img.height - side) / 2, side, side, 0, 0, PHOTO_SIZE, PHOTO_SIZE,
        );
        URL.revokeObjectURL(url);
        resolve(canvas.toDataURL('image/jpeg', 0.85));
      };
      img.onerror = () => { URL.revokeObjectURL(url); reject(); };
      img.src = url;
    });
  }

  photoInput.addEventListener('change', async () => {
    const file = photoInput.files[0];
    photoInput.value = '';
    if (!file) return;
    try {
      data.personal.photo = await processPhoto(file);
      drawPhoto();
      changed();
    } catch {
      alert('This image could not be read. Please choose a JPG, PNG or WebP file.');
    }
  });

  photoRemove.addEventListener('click', () => {
    data.personal.photo = '';
    drawPhoto();
    changed();
  });

  drawPhoto();

  /* ---------- Title, download, mobile preview ---------- */

  el.title.value = resume.title;
  el.title.addEventListener('input', () => {
    resume.title = el.title.value.trim() || 'Untitled resume';
    document.title = `${resume.title} — NootaResume`;
    changed();
  });
  el.title.addEventListener('blur', () => { el.title.value = resume.title; });
  el.title.addEventListener('keydown', (event) => { if (event.key === 'Enter') el.title.blur(); });

  /* ---------- Export & Import Handlers ---------- */

  function parseDownloadFilename(response, fallbackName) {
    const disposition = response.headers.get('content-disposition') || '';
    const match = disposition.match(/filename="?([^";\n]+)"?/i);
    if (match && match[1]) return match[1];
    const safeTitle = (resume.title || 'resume').trim().replace(/[^a-z0-9\-_]+/gi, '-').replace(/^-+|-+$/g, '').toLowerCase() || 'resume';
    return fallbackName || `${safeTitle}-ATS.pdf`;
  }

  async function downloadPdf() {
    if (window.HLoader) {
      HLoader.show('Generating ATS PDF document...', false);
    }

    try {
      await save();

      let response;
      if (window.EXPORT_PDF_URL) {
        const exportUrl = new URL(window.EXPORT_PDF_URL, window.location.origin);
        if (Array.isArray(resume.pageBreaks) && resume.pageBreaks.length) {
          exportUrl.searchParams.set('pageBreaks', resume.pageBreaks.join(','));
        }
        response = await fetch(exportUrl.toString(), {
          method: 'GET',
          headers: {
            'Accept': 'application/pdf',
            'X-Requested-With': 'XMLHttpRequest',
          },
        });
      } else if (window.GUEST_EXPORT_PDF_URL) {
        response = await fetch(window.GUEST_EXPORT_PDF_URL, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/pdf',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': window.CSRF_TOKEN || '',
          },
          body: JSON.stringify({
            title: resume.title,
            template: resume.template,
            color: resume.color,
            section_order: resume.section_order || null,
            pageBreaks: resume.pageBreaks || [],
            data: resume.data,
          }),
        });
      } else {
        throw new Error('PDF export endpoint is not configured.');
      }

      if (response.status === 401 || response.redirected) {
        try {
          localStorage.setItem('nootaresume_guest_draft', JSON.stringify({
            title: resume.title,
            template: resume.template,
            color: resume.color,
            section_order: resume.section_order,
            data: resume.data,
          }));
        } catch {}
        window.location.href = (response.redirected && response.url)
          ? response.url
          : ('/login?redirect=' + encodeURIComponent(window.location.href));
        return;
      }

      if (response.status === 403) {
        let payload = {};
        try { payload = await response.json(); } catch {}
        if (payload.open_paywall && typeof window.openPaywallModal === 'function') {
          window.openPaywallModal(payload.template || resume.template);
          return;
        }
        alert(payload.message || 'Please unlock this template to download PDF.');
        return;
      }

      const contentType = (response.headers.get('content-type') || '').toLowerCase();
      if (!response.ok || !contentType.includes('application/pdf')) {
        throw new Error(`PDF export failed with status ${response.status}`);
      }

      const blob = await response.blob();
      const filename = parseDownloadFilename(response);
      downloadBlob(blob, filename, 'application/pdf');
      showToast('ATS PDF downloaded');
    } catch (err) {
      console.error('PDF export error:', err);
      alert('Could not generate PDF right now. Please try again.');
    } finally {
      if (window.HLoader) {
        HLoader.hide();
      }
    }
  }

  function downloadBlob(content, filename, mimeType) {
    const blob = content instanceof Blob ? content : new Blob([content], { type: mimeType });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    setTimeout(() => URL.revokeObjectURL(url), 1000);
  }

  function generateAtsText() {
    const p = data.personal || {};
    const lines = [];
    lines.push((p.fullName || resume.title || 'RESUME').toUpperCase());
    if (p.jobTitle) lines.push(p.jobTitle);

    const contactParts = [p.email, p.phone, p.location, p.website].filter(Boolean);
    if (contactParts.length) lines.push(contactParts.join(' | '));

    if (data.socials && data.socials.length) {
      const socParts = data.socials
        .map((s) => (s.label ? `${s.label}: ` : '') + (s.url || ''))
        .filter(Boolean);
      if (socParts.length) lines.push(socParts.join(' | '));
    }

    lines.push('='.repeat(50));
    lines.push('');

    if (data.summary && data.summary.trim()) {
      lines.push('PROFESSIONAL SUMMARY');
      lines.push('-'.repeat(25));
      lines.push(data.summary.trim());
      lines.push('');
    }

    if (data.experience && data.experience.length) {
      lines.push('WORK EXPERIENCE');
      lines.push('-'.repeat(25));
      data.experience.forEach((exp) => {
        const dates = [exp.start, exp.end || 'Present'].filter(Boolean).join(' - ');
        let h = (exp.role || 'Position') + (exp.company ? ` | ${exp.company}` : '');
        const meta = [dates, exp.location].filter(Boolean);
        if (meta.length) h += ` (${meta.join(', ')})`;
        lines.push(h);

        if (exp.description) {
          exp.description.split(/\r?\n/).forEach((l) => {
            const trimmed = l.trim();
            if (trimmed) {
              const bullet = trimmed.startsWith('•') || trimmed.startsWith('-') ? trimmed : `• ${trimmed}`;
              lines.push(`  ${bullet}`);
            }
          });
        }
        lines.push('');
      });
    }

    if (data.education && data.education.length) {
      lines.push('EDUCATION');
      lines.push('-'.repeat(25));
      data.education.forEach((edu) => {
        const dates = [edu.start, edu.end].filter(Boolean).join(' - ');
        let h = (edu.degree || 'Degree') + (edu.school ? ` | ${edu.school}` : '');
        const meta = [dates, edu.location].filter(Boolean);
        if (meta.length) h += ` (${meta.join(', ')})`;
        lines.push(h);

        if (edu.description) {
          edu.description.split(/\r?\n/).forEach((l) => {
            const trimmed = l.trim();
            if (trimmed) lines.push(`  • ${trimmed.replace(/^[•\-\s]+/, '')}`);
          });
        }
        lines.push('');
      });
    }

    if (data.skills && data.skills.length) {
      lines.push('SKILLS');
      lines.push('-'.repeat(25));
      const cleanSkills = data.skills
        .map((s) => (typeof s === 'string' ? s.split(':')[0].trim() : (s.name || '')))
        .filter(Boolean);
      lines.push(cleanSkills.join(', '));
      lines.push('');
    }

    if (data.projects && data.projects.length) {
      lines.push('PROJECTS');
      lines.push('-'.repeat(25));
      data.projects.forEach((pr) => {
        const dates = [pr.start, pr.end].filter(Boolean).join(' - ');
        const meta = [pr.role, dates, pr.link].filter(Boolean);
        lines.push((pr.name || 'Project') + (meta.length ? ` (${meta.join(', ')})` : ''));
        if (pr.description) {
          pr.description.split(/\r?\n/).forEach((l) => {
            const trimmed = l.trim();
            if (trimmed) lines.push(`  • ${trimmed.replace(/^[•\-\s]+/, '')}`);
          });
        }
        lines.push('');
      });
    }

    if (data.certificates && data.certificates.length) {
      lines.push('CERTIFICATIONS');
      lines.push('-'.repeat(25));
      data.certificates.forEach((c) => {
        const meta = [c.issuer, c.date, c.link].filter(Boolean);
        lines.push((c.name || 'Certificate') + (meta.length ? ` — ${meta.join(', ')}` : ''));
      });
      lines.push('');
    }

    if (data.languages && data.languages.length) {
      lines.push('LANGUAGES');
      lines.push('-'.repeat(25));
      const cleanLangs = data.languages
        .map((l) => (typeof l === 'string' ? l.replace(':', ' (') + (l.includes(':') ? ')' : '') : (l.language || '')))
        .filter(Boolean);
      lines.push(cleanLangs.join(', '));
      lines.push('');
    }

    if (data.hobbies && data.hobbies.length) {
      lines.push('INTERESTS & HOBBIES');
      lines.push('-'.repeat(25));
      const cleanHobbies = data.hobbies
        .map((h) => (typeof h === 'string' ? h : (h.name || '')))
        .filter(Boolean);
      lines.push(cleanHobbies.join(', '));
      lines.push('');
    }

    return lines.join('\n').trim() + '\n';
  }

  function downloadTxt() {
    save();
    const text = generateAtsText();
    const filename = `${resume.title.toLowerCase().replace(/[^a-z0-9]+/g, '-')}-ats.txt`;
    downloadBlob(text, filename, 'text/plain;charset=utf-8');
    showToast('ATS Plain Text downloaded');
  }

  function downloadJson() {
    save();
    const exportData = {
      version: '2.0',
      generator: 'NootaResume',
      exported_at: new Date().toISOString(),
      title: resume.title,
      template: resume.template,
      color: resume.color,
      pageBreaks: resume.pageBreaks || [],
      data: resume.data,
    };
    const filename = `${resume.title.toLowerCase().replace(/[^a-z0-9]+/g, '-')}.json`;
    downloadBlob(JSON.stringify(exportData, null, 2), filename, 'application/json');
    showToast('JSON backup downloaded');
  }

  function copyAtsText() {
    const text = generateAtsText();
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(text).then(() => {
        showToast('ATS Plain Text copied to clipboard');
      }).catch(() => {
        fallbackCopyText(text);
      });
    } else {
      fallbackCopyText(text);
    }
  }

  function fallbackCopyText(text) {
    const textarea = document.createElement('textarea');
    textarea.value = text;
    textarea.style.position = 'fixed';
    textarea.style.opacity = '0';
    document.body.appendChild(textarea);
    textarea.select();
    try {
      document.execCommand('copy');
      showToast('ATS Plain Text copied to clipboard');
    } catch {
      alert('Could not copy automatically. Please export as text instead.');
    }
    document.body.removeChild(textarea);
  }

  function showToast(message) {
    let toast = document.getElementById('editorToast');
    if (!toast) {
      toast = document.createElement('div');
      toast.id = 'editorToast';
      toast.style.cssText =
        'position: fixed; bottom: 24px; right: 24px; background: #1f2937; color: #ffffff; padding: 12px 20px; border-radius: 8px; font-size: 14px; font-weight: 500; box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1), 0 4px 6px -2px rgba(0,0,0,0.05); z-index: 9999; opacity: 0; transform: translateY(10px); transition: opacity 0.2s ease, transform 0.2s ease; display: flex; align-items: center; gap: 8px;';
      document.body.appendChild(toast);
    }
    toast.textContent = `✓ ${message}`;
    toast.style.opacity = '1';
    toast.style.transform = 'translateY(0)';
    clearTimeout(toast._timer);
    toast._timer = setTimeout(() => {
      toast.style.opacity = '0';
      toast.style.transform = 'translateY(10px)';
    }, 2800);
  }

  function normalizeJsonData(raw) {
    if (raw.basics || raw.work) {
      const b = raw.basics || {};
      const loc = b.location || {};
      const locParts = [loc.address, loc.city, loc.region, loc.countryCode].filter(Boolean);
      return {
        title: b.name ? `${b.name}'s Resume` : (raw.title || 'Imported Resume'),
        template: raw.template || 'classic',
        color: raw.color || '#3b82f6',
        data: {
          personal: {
            fullName: b.name || '',
            jobTitle: b.label || '',
            email: b.email || '',
            phone: b.phone || '',
            location: locParts.join(', '),
            website: b.url || '',
            photo: b.image || '',
          },
          summary: b.summary || '',
          experience: (raw.work || []).map((w) => ({
            role: w.position || '',
            company: w.name || '',
            location: w.location || '',
            start: w.startDate || '',
            end: w.endDate || 'Present',
            description: [w.summary, ...(w.highlights || []).map((h) => `• ${h}`)].filter(Boolean).join('\n'),
          })),
          education: (raw.education || []).map((e) => ({
            degree: [e.studyType, e.area].filter(Boolean).join(', ') || 'Degree',
            school: e.institution || '',
            location: e.location || '',
            start: e.startDate || '',
            end: e.endDate || '',
            description: [e.score ? `GPA: ${e.score}` : '', (e.courses || []).length ? `Courses: ${e.courses.join(', ')}` : ''].filter(Boolean).join('\n'),
          })),
          skills: (raw.skills || []).flatMap((s) => [s.name, ...(s.keywords || [])]).filter(Boolean),
          languages: (raw.languages || []).map((l) => (l.language || '') + (l.fluency ? `:${l.fluency}` : '')).filter(Boolean),
          hobbies: (raw.interests || []).map((i) => i.name).filter(Boolean),
          socials: (b.profiles || []).map((p) => ({ label: p.network || 'Profile', url: p.url || '' })),
          projects: (raw.projects || []).map((p) => ({
            name: p.name || '',
            role: Array.isArray(p.roles) ? p.roles.join(', ') : '',
            link: p.url || '',
            start: p.startDate || '',
            end: p.endDate || '',
            description: [p.description, ...(p.highlights || []).map((h) => `• ${h}`)].filter(Boolean).join('\n'),
          })),
          certificates: (raw.certificates || []).map((c) => ({
            name: c.name || '',
            issuer: c.issuer || '',
            date: c.date || '',
            link: c.url || '',
          })),
        },
      };
    }

    const d = raw.data || raw;
    return {
      title: raw.title || 'Imported Resume',
      template: raw.template || 'classic',
      color: raw.color || '#3b82f6',
      data: {
        personal: Object.assign({ fullName: '', jobTitle: '', email: '', phone: '', location: '', website: '', photo: '' }, d.personal || {}),
        summary: d.summary || '',
        experience: Array.isArray(d.experience) ? d.experience : [],
        education: Array.isArray(d.education) ? d.education : [],
        skills: Array.isArray(d.skills) ? d.skills : [],
        languages: Array.isArray(d.languages) ? d.languages : [],
        hobbies: Array.isArray(d.hobbies) ? d.hobbies : [],
        socials: Array.isArray(d.socials) ? d.socials : [],
        projects: Array.isArray(d.projects) ? d.projects : [],
        certificates: Array.isArray(d.certificates) ? d.certificates : [],
      },
    };
  }

  function applyImportedData(normalized) {
    if (normalized.title) {
      resume.title = normalized.title;
      el.title.value = resume.title;
      document.title = `${resume.title} — NootaResume`;
    }
    if (normalized.template) resume.template = normalized.template;
    if (normalized.color) resume.color = normalized.color;

    Object.keys(normalized.data).forEach((k) => {
      data[k] = normalized.data[k];
    });
    resume.data = data;

    // Refresh simple bound fields in details panel
    document.querySelectorAll('[data-panel="details"] [data-bind]').forEach((input) => {
      input.value = getPath(input.dataset.bind) || '';
    });

    // Re-render lists
    Object.keys(LISTS).forEach(renderList);

    // Re-render tags
    document.querySelectorAll('[data-tags]').forEach((box) => {
      const list = box.dataset.tags;
      const input = box.querySelector('input');
      box.querySelectorAll('.tag').forEach((t) => t.remove());
      (data[list] || []).forEach((value, i) => {
        const tag = document.createElement('span');
        tag.className = 'tag';
        tag.innerHTML = `${esc(value)}<button type="button" data-i="${i}" aria-label="Remove ${esc(value)}">×</button>`;
        box.insertBefore(tag, input);
      });
    });

    // Re-draw photo, custom labels & preview
    drawPhoto();
    renderCustomLabels();
    renderPreview();
    changed();
    showToast('Resume data imported successfully');
  }

  // Import file input listener
  const importFileInput = document.getElementById('importFileInput');
  if (importFileInput) {
    importFileInput.addEventListener('change', (e) => {
      const file = e.target.files[0];
      if (!file) return;
      const reader = new FileReader();
      reader.onload = (event) => {
        try {
          const parsed = JSON.parse(event.target.result);
          const normalized = normalizeJsonData(parsed);
          applyImportedData(normalized);
        } catch {
          alert('Could not read JSON file. Please ensure it is a valid JSON document.');
        }
        importFileInput.value = '';
      };
      reader.readAsText(file);
    });
  }

  // Export dropdown menu trigger
  const exportMenuTrigger = document.getElementById('exportMenuTrigger');
  const exportDropdownMenu = document.getElementById('exportDropdownMenu');
  if (exportMenuTrigger && exportDropdownMenu) {
    exportMenuTrigger.addEventListener('click', (e) => {
      e.stopPropagation();
      const open = exportDropdownMenu.style.display === 'block';
      exportDropdownMenu.style.display = open ? 'none' : 'block';
    });

    document.addEventListener('click', () => {
      exportDropdownMenu.style.display = 'none';
    });
  }

  // Wire buttons
  const downloadBtn = document.getElementById('downloadBtn');
  if (downloadBtn) downloadBtn.addEventListener('click', downloadPdf);

  const exportPdfBtn = document.getElementById('exportPdfBtn');
  if (exportPdfBtn) exportPdfBtn.addEventListener('click', downloadPdf);

  const exportTxtBtn = document.getElementById('exportTxtBtn');
  if (exportTxtBtn) exportTxtBtn.addEventListener('click', downloadTxt);

  const copyTxtBtn = document.getElementById('copyTxtBtn');
  if (copyTxtBtn) copyTxtBtn.addEventListener('click', copyAtsText);

  const exportJsonBtn = document.getElementById('exportJsonBtn');
  if (exportJsonBtn) exportJsonBtn.addEventListener('click', downloadJson);

  /* ---------- ATS Readiness & Quality Checker ---------- */

  const ACTION_VERBS = [
    'accelerated', 'achieved', 'administered', 'analyzed', 'architected', 'automated',
    'built', 'championed', 'collaborated', 'composed', 'constructed', 'created',
    'decreased', 'delivered', 'designed', 'developed', 'devised', 'directed', 'discovered',
    'doubled', 'drove', 'engineered', 'established', 'evaluated', 'expanded', 'expedited',
    'formulated', 'generated', 'guided', 'headed', 'identified', 'implemented', 'improved',
    'increased', 'initiated', 'innovated', 'instituted', 'integrated', 'invented',
    'launched', 'led', 'managed', 'maximized', 'mentored', 'minimized', 'modernized',
    'negotiated', 'optimized', 'orchestrated', 'organized', 'overhauled', 'oversaw',
    'partnered', 'pioneered', 'planned', 'produced', 'promoted', 'reduced', 'refactored',
    'resolved', 'restructured', 'revamped', 'saved', 'scaled', 'simplified', 'spearheaded',
    'standardized', 'streamlined', 'strengthened', 'supervised', 'surpassed', 'transformed',
    'tripled', 'upgraded', 'validated', 'yielded'
  ];

  function evaluateAtsScore() {
    const personal = data.personal || {};
    const exp = data.experience || [];
    const edu = data.education || [];
    const skills = data.skills || [];

    let score = 0;
    const breakdown = [];
    const suggestions = [];

    // 1. Contact Completeness (max 20)
    let contactScore = 0;
    const missingContact = [];
    if (personal.fullName && personal.fullName.trim()) contactScore += 5;
    else missingContact.push('Full Name');

    if (personal.email && personal.email.includes('@') && personal.email.includes('.')) contactScore += 5;
    else missingContact.push('Email');

    if (personal.phone && personal.phone.trim()) contactScore += 5;
    else missingContact.push('Phone');

    if (personal.city || personal.country || personal.address) contactScore += 5;
    else missingContact.push('Location (City/Country)');

    score += contactScore;
    breakdown.push({
      category: 'Contact Information',
      score: contactScore,
      max: 20,
      status: contactScore === 20 ? 'pass' : (contactScore >= 10 ? 'warn' : 'fail'),
      summary: contactScore === 20 ? 'All essential contact details provided' : `Missing: ${missingContact.join(', ')}`
    });

    if (missingContact.length) {
      suggestions.push({
        text: `Add your ${missingContact.join(' and ')} so recruiters can reach you.`,
        tabIndex: 0
      });
    }

    // 2. Professional Summary (max 20)
    let summaryScore = 0;
    const summary = (personal.summary || '').trim();
    const wordCount = summary ? summary.split(/\s+/).filter(Boolean).length : 0;
    if (wordCount >= 30) {
      summaryScore = 20;
    } else if (wordCount >= 10) {
      summaryScore = 12;
    } else if (wordCount > 0) {
      summaryScore = 5;
    }

    score += summaryScore;
    breakdown.push({
      category: 'Professional Summary',
      score: summaryScore,
      max: 20,
      status: summaryScore === 20 ? 'pass' : (summaryScore >= 12 ? 'warn' : 'fail'),
      summary: wordCount >= 30
        ? `Strong summary (${wordCount} words)`
        : (wordCount > 0 ? `Summary is short (${wordCount} words, recommend 30-80 words)` : 'No summary provided')
    });

    if (wordCount < 30) {
      suggestions.push({
        text: wordCount === 0
          ? 'Add a 2–3 sentence professional summary highlighting your top achievements and core skills.'
          : 'Expand your professional summary to at least 30 words for better ATS keyword matching.',
        tabIndex: 0
      });
    }

    // 3. Work Experience & Impact (max 30)
    let expScore = 0;
    const actionVerbsFound = new Set();
    let metricsFoundCount = 0;

    if (exp.length > 0) {
      expScore += 10;
      if (exp.length >= 2) expScore += 2;

      const allExpText = exp.map((e) => `${e.role || ''} ${e.description || ''}`).join(' ').toLowerCase();

      ACTION_VERBS.forEach((verb) => {
        const regex = new RegExp(`\\b${verb}\\b`, 'i');
        if (regex.test(allExpText)) {
          actionVerbsFound.add(verb);
        }
      });

      const metricMatches = allExpText.match(/(\d+[\d,.]*\s*(%|\$|€|£|k|m|x|\+)?|(\$|€|£)\s*\d+)/gi);
      if (metricMatches) {
        metricsFoundCount = metricMatches.length;
      }

      const verbPoints = Math.min(10, actionVerbsFound.size * 2);
      expScore += verbPoints;

      const metricPoints = Math.min(8, metricsFoundCount * 2);
      expScore += metricPoints;
    }

    expScore = Math.min(30, expScore);
    score += expScore;

    breakdown.push({
      category: 'Work Experience & Impact',
      score: expScore,
      max: 30,
      status: expScore >= 24 ? 'pass' : (expScore >= 14 ? 'warn' : 'fail'),
      summary: exp.length === 0
        ? 'No experience added'
        : `${exp.length} role(s), ${actionVerbsFound.size} action verb(s), ${metricsFoundCount} metric(s) found`
    });

    if (exp.length === 0) {
      suggestions.push({
        text: 'Add your primary work experience or internship positions.',
        tabIndex: 1
      });
    } else {
      if (actionVerbsFound.size < 3) {
        suggestions.push({
          text: 'Start your experience bullet points with strong action verbs (e.g. Led, Optimized, Spearheaded, Built).',
          tabIndex: 1
        });
      }
      if (metricsFoundCount < 1) {
        suggestions.push({
          text: 'Add quantifiable results (e.g. "Increased performance by 35%" or "Managed team of 8"). Recruiters love numbers.',
          tabIndex: 1
        });
      }
    }

    // 4. Skills & Keywords (max 15)
    let skillsScore = 0;
    if (skills.length >= 5) skillsScore = 15;
    else if (skills.length >= 3) skillsScore = 10;
    else if (skills.length > 0) skillsScore = 5;

    score += skillsScore;
    breakdown.push({
      category: 'Skills & Keywords',
      score: skillsScore,
      max: 15,
      status: skillsScore === 15 ? 'pass' : (skillsScore >= 10 ? 'warn' : 'fail'),
      summary: `${skills.length} skill(s) listed (optimal: 5+)`
    });

    if (skills.length < 5) {
      suggestions.push({
        text: `Add ${5 - skills.length} more technical or interpersonal skill(s) to pass resume keyword parsers.`,
        tabIndex: 3
      });
    }

    // 5. Education & Credentials (max 15)
    let eduScore = 0;
    if (edu.length > 0) {
      eduScore += 10;
      if (edu.length >= 2 || (data.certificates && data.certificates.length > 0)) eduScore += 5;
    }
    eduScore = Math.min(15, eduScore);
    score += eduScore;

    breakdown.push({
      category: 'Education & Credentials',
      score: eduScore,
      max: 15,
      status: eduScore >= 10 ? 'pass' : 'fail',
      summary: edu.length > 0 ? `${edu.length} education entry/entries` : 'No education listed'
    });

    if (edu.length === 0) {
      suggestions.push({
        text: 'List your highest degree, certificate, or academic institution.',
        tabIndex: 2
      });
    }

    return {
      score: Math.min(100, Math.max(0, score)),
      breakdown,
      suggestions
    };
  }

  function updateAtsScore() {
    const trigger = document.getElementById('atsCheckerTrigger');
    const scoreVal = document.getElementById('atsScoreValue');
    if (!trigger || !scoreVal) return;

    const result = evaluateAtsScore();
    const s = result.score;
    scoreVal.textContent = `${s}%`;

    scoreVal.classList.remove('ats-strong', 'ats-good', 'ats-attention');
    if (s >= 80) scoreVal.classList.add('ats-strong');
    else if (s >= 55) scoreVal.classList.add('ats-good');
    else scoreVal.classList.add('ats-attention');
  }

  function renderAtsModal() {
    const modal = document.getElementById('atsCheckerModal');
    if (!modal) return;

    const result = evaluateAtsScore();
    const scoreNum = document.getElementById('atsModalScoreNumber');
    const badge = document.getElementById('atsModalScoreBadge');
    const statusPill = document.getElementById('atsModalStatusPill');
    const summaryText = document.getElementById('atsModalSummaryText');
    const breakdownList = document.getElementById('atsBreakdownList');
    const suggestionsList = document.getElementById('atsSuggestionsList');

    if (scoreNum) scoreNum.textContent = `${result.score}%`;

    let color = '#ef4444';
    let pillText = 'Needs Attention';
    let pillBg = 'rgba(239, 68, 68, 0.2)';
    let pillBorder = 'rgba(239, 68, 68, 0.3)';
    let summary = 'Your resume needs essential additions before applying to ensure it passes ATS filters.';

    if (result.score >= 80) {
      color = '#10b981';
      pillText = 'ATS Strong';
      pillBg = 'rgba(16, 185, 129, 0.2)';
      pillBorder = 'rgba(16, 185, 129, 0.3)';
      summary = 'Outstanding! Your resume is comprehensive, quantified, and ready for recruiter screening.';
    } else if (result.score >= 55) {
      color = '#f59e0b';
      pillText = 'Good / Needs Polish';
      pillBg = 'rgba(245, 158, 11, 0.2)';
      pillBorder = 'rgba(245, 158, 11, 0.3)';
      summary = 'Good foundation. Polish your bullet points and action verbs to maximize your interview callbacks.';
    }

    if (badge) badge.style.background = color;
    if (statusPill) {
      statusPill.textContent = pillText;
      statusPill.style.background = pillBg;
      statusPill.style.borderColor = pillBorder;
      statusPill.style.color = color === '#10b981' ? '#34d399' : (color === '#f59e0b' ? '#fbbf24' : '#f87171');
    }
    if (summaryText) summaryText.textContent = summary;

    if (breakdownList) {
      breakdownList.innerHTML = result.breakdown.map((item) => {
        const pct = Math.round((item.score / item.max) * 100);
        const barColor = item.status === 'pass' ? '#10b981' : (item.status === 'warn' ? '#f59e0b' : '#ef4444');
        return `
          <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 12px 14px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
              <span style="font-weight: 600; font-size: 13.5px; color: #1e293b;">${item.category}</span>
              <span style="font-weight: 700; font-size: 13px; color: ${barColor};">${item.score}/${item.max} pts</span>
            </div>
            <div style="height: 6px; background: #e2e8f0; border-radius: 9999px; overflow: hidden; margin-bottom: 6px;">
              <div style="height: 100%; width: ${pct}%; background: ${barColor}; border-radius: 9999px; transition: width 0.3s ease;"></div>
            </div>
            <div style="font-size: 12px; color: #64748b;">${item.summary}</div>
          </div>
        `;
      }).join('');
    }

    if (suggestionsList) {
      if (result.suggestions.length === 0) {
        suggestionsList.innerHTML = `
          <div style="background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 10px; padding: 14px; color: #065f46; font-size: 13px; display: flex; align-items: center; gap: 8px;">
            <span style="font-size: 16px;">✓</span> All ATS checks passed! Your resume is looking strong.
          </div>
        `;
      } else {
        suggestionsList.innerHTML = result.suggestions.map((s) => `
          <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 10px 14px; display: flex; align-items: center; justify-content: space-between; gap: 12px;">
            <div style="display: flex; align-items: flex-start; gap: 10px;">
              <span style="color: #f59e0b; font-size: 15px; line-height: 1.2;">⚡</span>
              <span style="font-size: 13px; color: #334155; line-height: 1.4;">${s.text}</span>
            </div>
            <button type="button" class="btn btn-secondary btn-sm" data-jump-tab="${s.tabIndex}" style="white-space: nowrap; font-size: 12px; padding: 4px 10px;">Fix this</button>
          </div>
        `).join('');

        suggestionsList.querySelectorAll('[data-jump-tab]').forEach((btn) => {
          btn.onclick = () => {
            const idx = parseInt(btn.dataset.jumpTab, 10);
            modal.close();
            showTab(idx);
          };
        });
      }
    }
  }

  const atsTrigger = document.getElementById('atsCheckerTrigger');
  const atsModal = document.getElementById('atsCheckerModal');
  const closeAtsModalBtn = document.getElementById('closeAtsModalBtn');

  if (atsTrigger && atsModal) {
    atsTrigger.addEventListener('click', () => {
      renderAtsModal();
      atsModal.showModal();
    });
  }
  if (closeAtsModalBtn && atsModal) {
    closeAtsModalBtn.addEventListener('click', () => {
      atsModal.close();
    });
  }
  if (atsModal) {
    atsModal.addEventListener('click', (e) => {
      if (e.target === atsModal) atsModal.close();
    });
  }

  if (el.togglePreview) {
    el.togglePreview.addEventListener('click', () => {
      const showing = document.body.classList.toggle('show-preview');
      el.togglePreview.textContent = showing ? 'Edit' : 'Preview';
      renderPreview();
    });
  }

  document.addEventListener('keydown', (event) => {
    if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 's') {
      event.preventDefault();
      save();
    }
  });

  /* ---------- Init ---------- */

  document.title = `${resume.title} — NootaResume`;
  Object.keys(LISTS).forEach(renderList);
  renderCustomLabels();
  showTab(0);
  renderPreview();
  if (document.fonts) document.fonts.ready.then(renderPreview);

  // A freshly created resume has an automatic name: select it so it can be renamed right away
  const params = new URLSearchParams(location.search);
  if (params.has('new')) {
    el.title.focus();
    el.title.select();
    params.delete('new');
    history.replaceState(null, '', `${location.pathname}?${params}`);
  }
})();
