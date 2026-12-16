(function () {
  const { TEMPLATES, COLORS, SAMPLE, mountThumb } = window.CVRender;
  const user = window.CVM.Auth.current();
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // Signed-in visitors go straight to their dashboard (the header is handled by site.js)
  if (user) {
    document.querySelectorAll('[data-cta]').forEach((a) => { a.href = '/resumes'; });
  }

  document.getElementById('templateGrid').innerHTML = TEMPLATES.map((t) => `
    <a class="template-card" href="/resumes/create?template=${encodeURIComponent(t.id)}" data-reveal>
      <div class="template-card-media">
        <div data-thumb="${t.id}"${t.color ? ` data-color="${t.color}"` : ''}></div>
        <span class="template-card-cta">Use this template</span>
      </div>
      <h3>${t.name}</h3>
      <p class="muted">${t.description}</p>
    </a>`).join('');

  document.querySelectorAll('[data-thumb]').forEach((el) => {
    if (el.id === 'heroThumb' || el.classList.contains('hero-back')) return;
    mountThumb(el, SAMPLE, el.dataset.thumb, el.dataset.color);
  });

  /* ---------- Hero: live job title typing + design & accent color switching ---------- */

  const heroThumb = document.getElementById('heroThumb');
  const heroBack = document.querySelector('.hero-back');
  const swatches = document.getElementById('heroSwatches');
  const typing = document.getElementById('heroTyping');
  const heroColors = COLORS.slice(1, 6);

  const HERO_PROFILES = [
    { jobTitle: 'Senior Product Designer', template: 'modern', color: heroColors[1] || '#2f54eb' },
    { jobTitle: 'Full-Stack Engineer', template: 'executive', color: heroColors[0] || '#0f3a5c' },
    { jobTitle: 'Marketing Director', template: 'atelier', color: heroColors[2] || '#0f766e' },
    { jobTitle: 'Data Scientist', template: 'minimal', color: heroColors[4] || '#6d28d9' },
  ];

  const heroData = JSON.parse(JSON.stringify(SAMPLE));
  let profileIndex = 0;
  let currentTemplate = HERO_PROFILES[0].template;
  let currentColor = HERO_PROFILES[0].color;
  let colorIndex = Math.max(0, heroColors.indexOf(currentColor));
  let typingStopped = false;

  swatches.innerHTML = heroColors.map((c, i) => `
    <button type="button" class="swatch" style="background:${c}" aria-label="Accent color ${i + 1}" aria-pressed="${i === colorIndex}"></button>`).join('');

  function syncSwatches(color) {
    colorIndex = Math.max(0, heroColors.indexOf(color));
    swatches.querySelectorAll('.swatch').forEach((b, j) => {
      b.setAttribute('aria-pressed', String(j === colorIndex));
    });
  }

  function crossfadeMount(container, data, template, color, withSwap = true) {
    if (!container) return;
    const layer = document.createElement('div');
    layer.className = 'hero-layer';
    if (withSwap && !reduceMotion) {
      layer.classList.add('is-entering');
    }
    container.appendChild(layer);
    mountThumb(layer, data, template, color);

    if (!withSwap || reduceMotion) {
      while (container.children.length > 1) {
        container.firstElementChild.remove();
      }
      return;
    }

    requestAnimationFrame(() => {
      requestAnimationFrame(() => {
        layer.classList.remove('is-entering');
      });
    });

    setTimeout(() => {
      while (container.children.length > 1) {
        container.firstElementChild.remove();
      }
    }, 380);
  }

  if (heroBack) {
    crossfadeMount(heroBack, SAMPLE, heroBack.dataset.thumb || 'executive', heroBack.dataset.color, false);
  }

  function renderHeroResume(template, color, jobTitle, withSwap = true) {
    currentTemplate = template;
    currentColor = color;
    heroData.personal.jobTitle = jobTitle;
    syncSwatches(color);
    crossfadeMount(heroThumb, heroData, template, color, withSwap);
  }

  function updateHeroJobTitleLive(text) {
    heroData.personal.jobTitle = text;
    if (typing) typing.textContent = text;
    const titleEl = heroThumb.querySelector('.hero-layer:last-child .cv-title') || heroThumb.querySelector('.cv-title');
    if (titleEl) {
      titleEl.textContent = text || '\u00A0';
    }
  }

  swatches.addEventListener('click', (e) => {
    const btn = e.target.closest('.swatch');
    if (!btn) return;
    typingStopped = true; // a visitor's pick stays put
    const idx = [...swatches.children].indexOf(btn);
    const chosenColor = heroColors[idx];
    const activeProfile = HERO_PROFILES[profileIndex];
    renderHeroResume(currentTemplate, chosenColor, activeProfile.jobTitle, true);
    if (typing) typing.textContent = activeProfile.jobTitle;
  });

  if (reduceMotion) {
    renderHeroResume(HERO_PROFILES[0].template, HERO_PROFILES[0].color, HERO_PROFILES[0].jobTitle, false);
    if (typing) typing.textContent = HERO_PROFILES[0].jobTitle;
  } else {
    let charCount = HERO_PROFILES[0].jobTitle.length;
    let deleting = true;
    renderHeroResume(HERO_PROFILES[0].template, HERO_PROFILES[0].color, HERO_PROFILES[0].jobTitle, false);

    setTimeout(function tick() {
      if (typingStopped) return;
      const profile = HERO_PROFILES[profileIndex];
      const text = profile.jobTitle;

      charCount += deleting ? -1 : 1;
      updateHeroJobTitleLive(text.slice(0, charCount));

      let delay = deleting ? 32 : 65;
      if (!deleting && charCount === text.length) {
        deleting = true;
        delay = 2000;
      } else if (deleting && charCount === 0) {
        deleting = false;
        const prevTemplate = profile.template;
        profileIndex = (profileIndex + 1) % HERO_PROFILES.length;
        const nextProfile = HERO_PROFILES[profileIndex];

        if (heroBack) {
          crossfadeMount(heroBack, SAMPLE, prevTemplate, currentColor, true);
        }
        renderHeroResume(nextProfile.template, nextProfile.color, '\u00A0', true);
        delay = 380;
      }
      setTimeout(tick, delay);
    }, 2200);
  }

  /* ---------- Feature cards: cursor spotlight ---------- */

  document.querySelectorAll('.feature').forEach((card) => {
    card.addEventListener('pointermove', (e) => {
      const r = card.getBoundingClientRect();
      card.style.setProperty('--mx', `${e.clientX - r.left}px`);
      card.style.setProperty('--my', `${e.clientY - r.top}px`);
    });
  });
})();
