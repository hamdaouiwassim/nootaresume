/*
 * Shared Cover Letter & Work Certificate A4 Renderer
 * Used by the live document editors, dashboard thumbnails, and headless Chrome PDF output.
 */
(function () {
  const PAGE_WIDTH = 794;
  const PAGE_HEIGHT = 1123;

  const COLORS = ['#18181b', '#0f3a5c', '#2f54eb', '#0f766e', '#9f1239', '#b45309', '#6d28d9'];

  const COVER_LETTER_TEMPLATES = [
    { id: 'classic', name: 'Classic', description: 'Clean letterhead with traditional executive spacing.' },
    { id: 'modern', name: 'Modern', description: 'Crisp accent header band with structured contact strip.' },
    { id: 'executive', name: 'Executive', description: 'Two-tone sidebar letterhead with bold visual hierarchy.' },
    { id: 'minimal', name: 'Minimal', description: 'Quiet Swiss typography with generous whitespace.' },
    { id: 'atelier', name: 'Atelier', description: 'Editorial serif headings with fine-line dividers.' },
  ];

  const WORK_CERTIFICATE_TEMPLATES = [
    { id: 'official', name: 'Official Seal', description: 'Classic framed certificate with formal attestation seal.' },
    { id: 'classic', name: 'Classic Letterhead', description: 'Clean corporate letterhead and structured tenure block.' },
    { id: 'modern', name: 'Modern Corporate', description: 'Accent header bar with high-clarity verification grid.' },
    { id: 'executive', name: 'Executive Crest', description: 'Left accent spine with distinguished serif typography.' },
    { id: 'atelier', name: 'Atelier Formal', description: 'Warm editorial parchment border with classical styling.' },
  ];

  function esc(val) {
    return String(val ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function nl2p(text) {
    const clean = String(text ?? '').trim();
    if (!clean) return '';
    return clean
      .split(/\n\s*\n/)
      .map((para) => `<p style="margin: 0 0 13px; line-height: 1.65;">${esc(para).replace(/\n/g, '<br>')}</p>`)
      .join('');
  }

  function safeImageSrc(src) {
    const val = String(src ?? '').trim();
    if (/^data:image\/(png|jpeg|webp|svg\+xml);base64,/.test(val)) return val;
    if (/^\/?(images|storage)\/[\w\/.-]+\.(webp|png|jpe?g|svg)$/i.test(val)) return val;
    return '';
  }

  function formatDateDisplay(value) {
    const raw = String(value ?? '').trim();
    if (!raw) return '';
    if (/^\d{4}-\d{2}-\d{2}$/.test(raw)) {
      const dt = new Date(`${raw}T00:00:00`);
      if (!Number.isNaN(dt.getTime())) {
        return dt.toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' });
      }
    }
    return raw;
  }

  function defaultCoverLetterData() {
    const today = new Date().toISOString().slice(0, 10);
    return {
      sender: {
        fullName: 'Alex Bennett',
        jobTitle: 'Senior Product Designer',
        email: 'alex.bennett@example.com',
        phone: '+1 555 014 8820',
        location: 'Austin, TX',
        website: 'alexbennett.design',
      },
      recipient: {
        name: 'Hiring Manager',
        title: 'Head of Product Design',
        company: 'Northstar Labs',
        address: '420 Congress Ave, Austin, TX 78701',
      },
      letter: {
        date: today,
        subject: 'Application for Senior Product Designer',
        salutation: 'Dear Hiring Team,',
        opening: 'I am excited to apply for the Senior Product Designer role at Northstar Labs. With over seven years of experience shaping B2B SaaS workflows and design systems, I admire your focus on fast, accessible customer tools.',
        body: 'In my current role, I led the redesign of our core analytics suite, lifting activation by 28% and cutting onboarding support tickets in half. I partner closely with engineering and product leadership to ship measurable outcomes from discovery through production.\n\nI would welcome the opportunity to bring this user-centered craft and cross-functional rigor to Northstar Labs as you expand your platform.',
        closing: 'Thank you for your time and consideration. I look forward to discussing how my experience aligns with your team’s goals.',
        signOff: 'Sincerely,',
        signatureName: 'Alex Bennett',
      },
    };
  }

  function defaultWorkCertificateData() {
    const today = new Date().toISOString().slice(0, 10);
    return {
      company: {
        name: 'Northstar Technologies Inc.',
        tagline: 'Enterprise Cloud & Software Solutions',
        address: '420 Congress Ave, Suite 900, Austin, TX 78701',
        email: 'hr@northstartech.example',
        phone: '+1 555 019 3400',
        website: 'northstartech.example',
        logo: '',
      },
      certificate: {
        documentTitle: 'Certificate of Employment',
        referenceNumber: 'CERT-2026-0418',
        issueDate: today,
        issueLocation: 'Austin, TX',
        introStatement: 'To Whom It May Concern,',
      },
      employee: {
        fullName: 'Alex Bennett',
        employeeId: 'EMP-1084',
        jobTitle: 'Senior Product Designer',
        department: 'Product Design & Research',
        employmentType: 'Full-Time',
        startDate: '2022-03-01',
        endDate: today,
        isCurrent: false,
        responsibilities: 'Led end-to-end UX architecture, maintained the multi-product design system, mentored three junior designers, and collaborated with engineering teams on quarterly product releases.',
        commendation: 'Throughout their tenure, Alex demonstrated exceptional professionalism, ownership, and creative problem-solving, consistently delivering high-quality work on schedule.',
        closingNote: 'This certificate is issued upon the employee’s request for official verification purposes without any financial obligation on the part of the company.',
      },
      signatory: {
        name: 'Elena Rostova',
        title: 'Director of People & Culture',
        stampLabel: 'OFFICIAL HR VERIFIED',
      },
    };
  }

  function normalizeCoverLetter(raw) {
    const def = defaultCoverLetterData();
    const d = raw || {};
    return {
      sender: { ...def.sender, ...(d.sender || {}) },
      recipient: { ...def.recipient, ...(d.recipient || {}) },
      letter: { ...def.letter, ...(d.letter || {}) },
    };
  }

  function normalizeWorkCertificate(raw) {
    const def = defaultWorkCertificateData();
    const d = raw || {};
    return {
      company: { ...def.company, ...(d.company || {}) },
      certificate: { ...def.certificate, ...(d.certificate || {}) },
      employee: { ...def.employee, ...(d.employee || {}) },
      signatory: { ...def.signatory, ...(d.signatory || {}) },
    };
  }

  function renderCoverLetter(rawData, template = 'classic', color = '#18181b') {
    const d = normalizeCoverLetter(rawData);
    const s = d.sender;
    const r = d.recipient;
    const l = d.letter;
    const accent = /^#[0-9a-f]{3,8}$/i.test(color || '') ? color : '#18181b';
    const tpl = COVER_LETTER_TEMPLATES.some((t) => t.id === template) ? template : 'classic';

    const contactItems = [s.email, s.phone, s.location, s.website].filter(Boolean).map(esc);
    const dateText = formatDateDisplay(l.date);

    const bodyHtml = [
      l.salutation ? `<p style="margin: 0 0 16px; font-weight: 600; color: #18181b;">${esc(l.salutation)}</p>` : '',
      nl2p(l.opening),
      nl2p(l.body),
      nl2p(l.closing),
      `<div style="margin-top: 26px;">
        <p style="margin: 0 0 18px; color: #3f3f46;">${esc(l.signOff || 'Sincerely,')}</p>
        <div style="font-size: 16px; font-weight: 700; color: #18181b;">${esc(l.signatureName || s.fullName)}</div>
        ${s.jobTitle ? `<div style="font-size: 13px; color: #71717a; margin-top: 2px;">${esc(s.jobTitle)}</div>` : ''}
      </div>`,
    ].join('');

    const recipientBlock = `
      <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 24px; margin-bottom: 24px; font-size: 13.5px; color: #3f3f46;">
        <div>
          ${r.name ? `<div style="font-weight: 700; color: #18181b;">${esc(r.name)}</div>` : ''}
          ${r.title ? `<div>${esc(r.title)}</div>` : ''}
          ${r.company ? `<div style="font-weight: 600; color: #18181b;">${esc(r.company)}</div>` : ''}
          ${r.address ? `<div style="white-space: pre-line; color: #52525b;">${esc(r.address)}</div>` : ''}
        </div>
        ${dateText ? `<div style="font-size: 13px; color: #52525b; white-space: nowrap;">${esc(dateText)}</div>` : ''}
      </div>
      ${l.subject ? `<div style="margin-bottom: 20px; padding: 9px 14px; background: #f4f4f5; border-left: 3px solid ${accent}; font-size: 13.5px; font-weight: 700; color: #18181b;">Re: ${esc(l.subject)}</div>` : ''}
    `;

    if (tpl === 'modern') {
      return `
        <div class="doc-sheet" style="width:${PAGE_WIDTH}px;min-height:${PAGE_HEIGHT}px;background:#ffffff;color:#27272a;font-family:'Inter',system-ui,sans-serif;box-sizing:border-box;display:flex;flex-direction:column;">
          <header style="background:${accent};color:#ffffff;padding:42px 56px 34px;">
            <h1 style="margin:0;font-size:28px;font-weight:800;letter-spacing:-0.02em;color:#ffffff;">${esc(s.fullName || 'Your Name')}</h1>
            ${s.jobTitle ? `<p style="margin:6px 0 0;font-size:14.5px;opacity:0.9;font-weight:500;">${esc(s.jobTitle)}</p>` : ''}
            ${contactItems.length ? `<div style="margin-top:16px;display:flex;flex-wrap:wrap;gap:8px 18px;font-size:12.5px;opacity:0.92;">${contactItems.map((c) => `<span>${c}</span>`).join('')}</div>` : ''}
          </header>
          <div style="padding:40px 56px 52px;font-size:14px;flex:1;">
            ${recipientBlock}
            ${bodyHtml}
          </div>
        </div>`;
    }

    if (tpl === 'executive') {
      return `
        <div class="doc-sheet" style="width:${PAGE_WIDTH}px;min-height:${PAGE_HEIGHT}px;background:#ffffff;color:#27272a;font-family:'Inter',system-ui,sans-serif;box-sizing:border-box;display:grid;grid-template-columns:225px 1fr;">
          <aside style="background:${accent};color:#ffffff;padding:48px 28px;display:flex;flex-direction:column;justify-content:space-between;">
            <div>
              <div style="width:36px;height:4px;background:rgba(255,255,255,0.45);margin-bottom:20px;"></div>
              <h1 style="margin:0;font-size:22px;font-weight:800;line-height:1.2;color:#ffffff;">${esc(s.fullName || 'Your Name')}</h1>
              ${s.jobTitle ? `<p style="margin:8px 0 0;font-size:13px;opacity:0.85;line-height:1.4;">${esc(s.jobTitle)}</p>` : ''}
              <div style="margin-top:28px;padding-top:20px;border-top:1px solid rgba(255,255,255,0.18);display:flex;flex-direction:column;gap:9px;font-size:12px;opacity:0.92;word-break:break-word;">
                ${contactItems.map((c) => `<div>${c}</div>`).join('')}
              </div>
            </div>
            <div style="font-size:11px;opacity:0.65;letter-spacing:0.06em;text-transform:uppercase;">Cover Letter</div>
          </aside>
          <div style="padding:48px 48px 52px;font-size:14px;">
            ${recipientBlock}
            ${bodyHtml}
          </div>
        </div>`;
    }

    if (tpl === 'minimal') {
      return `
        <div class="doc-sheet" style="width:${PAGE_WIDTH}px;min-height:${PAGE_HEIGHT}px;background:#ffffff;color:#27272a;font-family:'Inter',system-ui,sans-serif;box-sizing:border-box;padding:58px 64px;">
          <header style="margin-bottom:36px;">
            <h1 style="margin:0;font-size:26px;font-weight:700;letter-spacing:-0.025em;color:#18181b;">${esc(s.fullName || 'Your Name')}</h1>
            ${s.jobTitle ? `<p style="margin:4px 0 0;font-size:14px;color:#71717a;">${esc(s.jobTitle)}</p>` : ''}
            ${contactItems.length ? `<div style="margin-top:12px;font-size:12.5px;color:#71717a;">${contactItems.join(' &nbsp;&middot;&nbsp; ')}</div>` : ''}
          </header>
          <div style="font-size:14px;">
            ${recipientBlock}
            ${bodyHtml}
          </div>
        </div>`;
    }

    if (tpl === 'atelier') {
      return `
        <div class="doc-sheet" style="width:${PAGE_WIDTH}px;min-height:${PAGE_HEIGHT}px;background:#fcfbf8;color:#27272a;font-family:'Inter',system-ui,sans-serif;box-sizing:border-box;padding:54px 62px;">
          <header style="text-align:center;padding-bottom:24px;margin-bottom:30px;border-bottom:1px solid ${accent};">
            <h1 style="margin:0;font-family:'Cinzel',Georgia,serif;font-size:28px;font-weight:600;letter-spacing:0.04em;color:${accent};">${esc(s.fullName || 'Your Name')}</h1>
            ${s.jobTitle ? `<p style="margin:6px 0 0;font-size:13px;letter-spacing:0.12em;text-transform:uppercase;color:#71717a;">${esc(s.jobTitle)}</p>` : ''}
            ${contactItems.length ? `<div style="margin-top:12px;font-size:12px;color:#52525b;">${contactItems.join(' &nbsp;|&nbsp; ')}</div>` : ''}
          </header>
          <div style="font-size:14px;">
            ${recipientBlock}
            ${bodyHtml}
          </div>
        </div>`;
    }

    // Default: classic
    return `
      <div class="doc-sheet" style="width:${PAGE_WIDTH}px;min-height:${PAGE_HEIGHT}px;background:#ffffff;color:#27272a;font-family:'Inter',system-ui,sans-serif;box-sizing:border-box;padding:52px 58px;">
        <header style="border-bottom:2px solid ${accent};padding-bottom:18px;margin-bottom:28px;display:flex;justify-content:space-between;align-items:flex-end;gap:24px;">
          <div>
            <h1 style="margin:0;font-size:26px;font-weight:800;letter-spacing:-0.02em;color:#18181b;">${esc(s.fullName || 'Your Name')}</h1>
            ${s.jobTitle ? `<p style="margin:4px 0 0;font-size:14px;font-weight:600;color:${accent};">${esc(s.jobTitle)}</p>` : ''}
          </div>
          ${contactItems.length ? `<div style="text-align:right;font-size:12.5px;color:#52525b;line-height:1.55;">${contactItems.map((c) => `<div>${c}</div>`).join('')}</div>` : ''}
        </header>
        <div style="font-size:14px;">
          ${recipientBlock}
          ${bodyHtml}
        </div>
      </div>`;
  }

  function renderWorkCertificate(rawData, template = 'official', color = '#18181b') {
    const d = normalizeWorkCertificate(rawData);
    const co = d.company;
    const cert = d.certificate;
    const emp = d.employee;
    const sig = d.signatory;
    const accent = /^#[0-9a-f]{3,8}$/i.test(color || '') ? color : '#18181b';
    const tpl = WORK_CERTIFICATE_TEMPLATES.some((t) => t.id === template) ? template : 'official';

    const logoSrc = safeImageSrc(co.logo);
    const logoHtml = logoSrc
      ? `<img src="${esc(logoSrc)}" alt="${esc(co.name)}" style="max-height:54px;max-width:140px;object-fit:contain;display:block;">`
      : '';

    const startFormatted = formatDateDisplay(emp.startDate) || '—';
    const endFormatted = emp.isCurrent ? 'Present (Currently Employed)' : (formatDateDisplay(emp.endDate) || '—');
    const issueFormatted = formatDateDisplay(cert.issueDate);
    const companyContacts = [co.address, co.phone, co.email, co.website].filter(Boolean).map(esc);

    const tenureRows = [
      ['Employee Name', emp.fullName || 'Employee Name'],
      emp.employeeId ? ['Employee ID', emp.employeeId] : null,
      ['Job Title / Role', emp.jobTitle || '—'],
      emp.department ? ['Department', emp.department] : null,
      emp.employmentType ? ['Employment Status', emp.employmentType] : null,
      ['Employment Period', `${startFormatted} — ${endFormatted}`],
    ].filter(Boolean);

    const detailsTable = `
      <div style="margin:22px 0;border:1px solid #e4e4e7;border-radius:10px;overflow:hidden;background:#fafafa;">
        ${tenureRows.map(([k, v], idx) => `
          <div style="display:grid;grid-template-columns:190px 1fr;padding:10px 16px;font-size:13.5px;${idx > 0 ? 'border-top:1px solid #e4e4e7;' : ''}">
            <div style="font-weight:600;color:#52525b;">${esc(k)}</div>
            <div style="font-weight:600;color:#18181b;">${esc(v)}</div>
          </div>
        `).join('')}
      </div>
    `;

    const attestationText = emp.isCurrent
      ? `This is to certify that <strong>${esc(emp.fullName || 'the employee')}</strong> is currently employed with <strong>${esc(co.name || 'our organization')}</strong> as <strong>${esc(emp.jobTitle || 'a team member')}</strong>${emp.department ? ` in the <strong>${esc(emp.department)}</strong> department` : ''}, having joined on <strong>${esc(startFormatted)}</strong>.`
      : `This is to certify that <strong>${esc(emp.fullName || 'the employee')}</strong> was employed with <strong>${esc(co.name || 'our organization')}</strong> as <strong>${esc(emp.jobTitle || 'a team member')}</strong>${emp.department ? ` in the <strong>${esc(emp.department)}</strong> department` : ''} from <strong>${esc(startFormatted)}</strong> to <strong>${esc(endFormatted)}</strong>.`;

    const bodyContent = `
      <div style="display:flex;justify-content:space-between;align-items:center;font-size:12.5px;color:#52525b;margin-bottom:22px;">
        <div>${cert.referenceNumber ? `<strong>Ref:</strong> ${esc(cert.referenceNumber)}` : ''}</div>
        <div>${[cert.issueLocation, issueFormatted].filter(Boolean).map(esc).join(' &middot; ')}</div>
      </div>

      ${cert.introStatement ? `<p style="margin:0 0 16px;font-size:14px;font-weight:600;color:#18181b;">${esc(cert.introStatement)}</p>` : ''}
      <p style="margin:0 0 16px;font-size:14.2px;line-height:1.7;color:#27272a;">${attestationText}</p>

      ${detailsTable}

      ${emp.responsibilities ? `
        <div style="margin:18px 0;">
          <div style="font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:${accent};margin-bottom:6px;">Key Responsibilities</div>
          <div style="font-size:13.8px;color:#27272a;">${nl2p(emp.responsibilities)}</div>
        </div>
      ` : ''}

      ${emp.commendation ? `<div style="font-size:13.8px;color:#27272a;margin-top:10px;">${nl2p(emp.commendation)}</div>` : ''}
      ${emp.closingNote ? `<p style="margin:14px 0 0;font-size:13px;color:#52525b;line-height:1.6;">${esc(emp.closingNote)}</p>` : ''}

      <div style="margin-top:42px;padding-top:22px;border-top:1px solid #e4e4e7;display:flex;justify-content:space-between;align-items:flex-end;gap:24px;">
        <div>
          <div style="font-size:12px;color:#71717a;margin-bottom:26px;">Authorized Signatory</div>
          <div style="width:210px;border-top:1.5px solid #18181b;padding-top:8px;">
            <div style="font-size:15px;font-weight:700;color:#18181b;">${esc(sig.name || 'Authorized Officer')}</div>
            ${sig.title ? `<div style="font-size:12.5px;color:#52525b;margin-top:2px;">${esc(sig.title)}</div>` : ''}
            ${co.name ? `<div style="font-size:12px;color:#71717a;margin-top:2px;">${esc(co.name)}</div>` : ''}
          </div>
        </div>
        ${sig.stampLabel ? `
          <div style="width:128px;height:128px;border-radius:50%;border:2.5px dashed ${accent};display:flex;align-items:center;justify-content:center;text-align:center;padding:12px;transform:rotate(-8deg);opacity:0.86;">
            <div style="border:1px solid ${accent};border-radius:50%;width:100%;height:100%;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:6px;">
              <div style="font-size:9px;font-weight:800;letter-spacing:0.08em;text-transform:uppercase;color:${accent};line-height:1.25;">${esc(sig.stampLabel)}</div>
              <div style="font-size:8.5px;color:#52525b;margin-top:4px;font-weight:600;">${esc(co.name || '')}</div>
            </div>
          </div>
        ` : ''}
      </div>
    `;

    if (tpl === 'modern') {
      return `
        <div class="doc-sheet" style="width:${PAGE_WIDTH}px;min-height:${PAGE_HEIGHT}px;background:#ffffff;color:#27272a;font-family:'Inter',system-ui,sans-serif;box-sizing:border-box;display:flex;flex-direction:column;">
          <header style="background:${accent};color:#ffffff;padding:34px 52px;display:flex;justify-content:space-between;align-items:center;gap:20px;">
            <div>
              <h1 style="margin:0;font-size:22px;font-weight:800;color:#ffffff;">${esc(co.name || 'Company Name')}</h1>
              ${co.tagline ? `<p style="margin:4px 0 0;font-size:12.5px;opacity:0.86;">${esc(co.tagline)}</p>` : ''}
            </div>
            ${logoHtml ? `<div style="background:#ffffff;padding:6px 10px;border-radius:8px;">${logoHtml}</div>` : ''}
          </header>
          <div style="padding:38px 54px 48px;flex:1;">
            <h2 style="margin:0 0 22px;font-size:21px;font-weight:800;text-transform:uppercase;letter-spacing:0.05em;color:${accent};">${esc(cert.documentTitle || 'Certificate of Employment')}</h2>
            ${bodyContent}
          </div>
          ${companyContacts.length ? `<footer style="padding:16px 54px;background:#f4f4f5;border-top:1px solid #e4e4e7;font-size:11.5px;color:#71717a;text-align:center;">${companyContacts.join(' &nbsp;&middot;&nbsp; ')}</footer>` : ''}
        </div>`;
    }

    if (tpl === 'executive') {
      return `
        <div class="doc-sheet" style="width:${PAGE_WIDTH}px;min-height:${PAGE_HEIGHT}px;background:#ffffff;color:#27272a;font-family:'Inter',system-ui,sans-serif;box-sizing:border-box;display:flex;border-left:14px solid ${accent};padding:48px 54px;">
          <div style="width:100%;display:flex;flex-direction:column;justify-content:space-between;">
            <div>
              <header style="display:flex;justify-content:space-between;align-items:flex-start;gap:20px;padding-bottom:20px;border-bottom:1.5px solid #e4e4e7;margin-bottom:26px;">
                <div>
                  <h1 style="margin:0;font-size:22px;font-weight:800;color:#18181b;">${esc(co.name || 'Company Name')}</h1>
                  ${co.tagline ? `<p style="margin:4px 0 0;font-size:12.5px;color:#71717a;">${esc(co.tagline)}</p>` : ''}
                  ${companyContacts.length ? `<p style="margin:6px 0 0;font-size:11.5px;color:#71717a;">${companyContacts.join(' · ')}</p>` : ''}
                </div>
                ${logoHtml}
              </header>
              <h2 style="margin:0 0 20px;font-family:'Cinzel',Georgia,serif;font-size:22px;font-weight:700;letter-spacing:0.04em;color:${accent};">${esc(cert.documentTitle || 'Certificate of Employment')}</h2>
              ${bodyContent}
            </div>
          </div>
        </div>`;
    }

    if (tpl === 'atelier') {
      return `
        <div class="doc-sheet" style="width:${PAGE_WIDTH}px;min-height:${PAGE_HEIGHT}px;background:#fcfbf8;color:#27272a;font-family:'Inter',system-ui,sans-serif;box-sizing:border-box;padding:34px;">
          <div style="min-height:${PAGE_HEIGHT - 68}px;border:1.5px solid ${accent};padding:38px 46px;box-sizing:border-box;display:flex;flex-direction:column;justify-content:space-between;">
            <div>
              <header style="text-align:center;margin-bottom:24px;">
                ${logoHtml ? `<div style="display:flex;justify-content:center;margin-bottom:10px;">${logoHtml}</div>` : ''}
                <div style="font-family:'Cinzel',Georgia,serif;font-size:20px;font-weight:700;color:#18181b;letter-spacing:0.05em;">${esc(co.name || 'Company Name')}</div>
                ${co.tagline ? `<div style="font-size:12px;color:#71717a;margin-top:3px;">${esc(co.tagline)}</div>` : ''}
                <div style="width:90px;height:2px;background:${accent};margin:16px auto;"></div>
                <h2 style="margin:0;font-family:'Cinzel',Georgia,serif;font-size:22px;font-weight:700;letter-spacing:0.07em;text-transform:uppercase;color:${accent};">${esc(cert.documentTitle || 'Certificate of Employment')}</h2>
              </header>
              ${bodyContent}
            </div>
            ${companyContacts.length ? `<footer style="margin-top:24px;padding-top:12px;border-top:1px solid #e4e4e7;text-align:center;font-size:11.5px;color:#71717a;">${companyContacts.join(' &nbsp;|&nbsp; ')}</footer>` : ''}
          </div>
        </div>`;
    }

    if (tpl === 'classic') {
      return `
        <div class="doc-sheet" style="width:${PAGE_WIDTH}px;min-height:${PAGE_HEIGHT}px;background:#ffffff;color:#27272a;font-family:'Inter',system-ui,sans-serif;box-sizing:border-box;padding:50px 56px;display:flex;flex-direction:column;justify-content:space-between;">
          <div>
            <header style="display:flex;justify-content:space-between;align-items:center;gap:20px;padding-bottom:18px;border-bottom:2.5px solid ${accent};margin-bottom:26px;">
              <div>
                <h1 style="margin:0;font-size:21px;font-weight:800;color:#18181b;">${esc(co.name || 'Company Name')}</h1>
                ${co.tagline ? `<p style="margin:3px 0 0;font-size:12.5px;color:#71717a;">${esc(co.tagline)}</p>` : ''}
              </div>
              ${logoHtml}
            </header>
            <h2 style="margin:0 0 22px;font-size:21px;font-weight:800;text-align:center;text-transform:uppercase;letter-spacing:0.06em;color:${accent};">${esc(cert.documentTitle || 'Certificate of Employment')}</h2>
            ${bodyContent}
          </div>
          ${companyContacts.length ? `<footer style="margin-top:24px;padding-top:14px;border-top:1px solid #e4e4e7;text-align:center;font-size:11.5px;color:#71717a;">${companyContacts.join(' &nbsp;&middot;&nbsp; ')}</footer>` : ''}
        </div>`;
    }

    // Default: official framed seal
    return `
      <div class="doc-sheet" style="width:${PAGE_WIDTH}px;min-height:${PAGE_HEIGHT}px;background:#ffffff;color:#27272a;font-family:'Inter',system-ui,sans-serif;box-sizing:border-box;padding:28px;">
        <div style="min-height:${PAGE_HEIGHT - 56}px;border:3px double ${accent};padding:38px 46px;box-sizing:border-box;display:flex;flex-direction:column;justify-content:space-between;">
          <div>
            <header style="display:flex;justify-content:space-between;align-items:center;gap:20px;padding-bottom:18px;border-bottom:1.5px solid #e4e4e7;margin-bottom:24px;">
              <div>
                <h1 style="margin:0;font-size:22px;font-weight:800;color:#18181b;">${esc(co.name || 'Company Name')}</h1>
                ${co.tagline ? `<p style="margin:4px 0 0;font-size:12.5px;color:#71717a;">${esc(co.tagline)}</p>` : ''}
              </div>
              ${logoHtml}
            </header>
            <div style="text-align:center;margin-bottom:24px;">
              <h2 style="margin:0;font-family:'Cinzel',Georgia,serif;font-size:23px;font-weight:700;letter-spacing:0.06em;text-transform:uppercase;color:${accent};">${esc(cert.documentTitle || 'Certificate of Employment')}</h2>
            </div>
            ${bodyContent}
          </div>
          ${companyContacts.length ? `<footer style="margin-top:24px;padding-top:12px;border-top:1px solid #e4e4e7;text-align:center;font-size:11.5px;color:#71717a;">${companyContacts.join(' &nbsp;&middot;&nbsp; ')}</footer>` : ''}
        </div>
      </div>`;
  }

  function mountDocThumb(el, kind, data, template, color) {
    if (!el) return;
    el.innerHTML = kind === 'work-certificate'
      ? renderWorkCertificate(data, template, color)
      : renderCoverLetter(data, template, color);
    const sheet = el.firstElementChild;
    if (!sheet) return;
    const fit = () => {
      if (el.clientWidth > 0) {
        sheet.style.transformOrigin = 'top left';
        sheet.style.transform = `scale(${el.clientWidth / PAGE_WIDTH})`;
      }
    };
    fit();
    if (!el._docObserver && 'ResizeObserver' in window) {
      el._docObserver = new ResizeObserver(fit);
      el._docObserver.observe(el);
    }
  }

  window.CVDocs = {
    PAGE_WIDTH,
    PAGE_HEIGHT,
    COLORS,
    COVER_LETTER_TEMPLATES,
    WORK_CERTIFICATE_TEMPLATES,
    defaultCoverLetterData,
    defaultWorkCertificateData,
    renderCoverLetter,
    renderWorkCertificate,
    mountDocThumb,
  };
})();

