/**
 * NootaResume Brand Loader & Spinner Controller
 * Supports:
 *  - HLoader.show(message, isDark)
 *  - HLoader.setText(message)
 *  - HLoader.hide()
 *  - HSpinner.start(buttonOrSelector)
 *  - HSpinner.stop(buttonOrSelector)
 *  - Auto spinner on form submission
 *  - Smooth brand page preloader dismiss
 */
(function (root) {
  'use strict';

  function resolvePath(filename) {
    if (window.location.protocol === 'file:') {
      return (window.location.pathname.includes('/laravel/public/') ? 'images/logos/' : 'laravel/public/images/logos/') + filename;
    }
    return '/images/logos/' + filename;
  }

  const HLoader = {
    overlayEl: null,

    show(message = 'Loading...', isDark = false) {
      const iconSrc = resolvePath(isDark ? 'nootaresume-loader-dark.svg' : 'nootaresume-loader.svg');
      
      if (!this.overlayEl) {
        this.overlayEl = document.createElement('div');
        this.overlayEl.id = 'hGlobalOverlayLoader';
        this.overlayEl.className = 'h-loader-overlay';
        this.overlayEl.innerHTML = `
          <div class="h-loader">
            <div class="h-loader-icon ${isDark ? 'h-loader-icon-dark' : ''}">
              <img src="${iconSrc}" alt="Loading..." class="h-loader-img">
            </div>
            <div class="h-loader-text">${message}</div>
          </div>
        `;
        document.body.appendChild(this.overlayEl);
      } else {
        const icon = this.overlayEl.querySelector('.h-loader-icon');
        const img = this.overlayEl.querySelector('.h-loader-img');
        const text = this.overlayEl.querySelector('.h-loader-text');
        if (icon) icon.className = `h-loader-icon ${isDark ? 'h-loader-icon-dark' : ''}`;
        if (img) img.src = iconSrc;
        if (text) text.textContent = message;
      }

      this.overlayEl.classList.toggle('dark-mode', isDark);
      requestAnimationFrame(() => {
        if (this.overlayEl) this.overlayEl.classList.add('is-active');
      });
    },

    setText(message) {
      if (this.overlayEl) {
        const text = this.overlayEl.querySelector('.h-loader-text');
        if (text) text.textContent = message;
      }
    },

    hide() {
      if (this.overlayEl) {
        this.overlayEl.classList.remove('is-active');
      }
    }
  };

  const HSpinner = {
    start(target) {
      const el = typeof target === 'string' ? document.querySelector(target) : target;
      if (el) el.classList.add('is-loading');
    },
    stop(target) {
      const el = typeof target === 'string' ? document.querySelector(target) : target;
      if (el) el.classList.remove('is-loading');
    }
  };

  root.HLoader = HLoader;
  root.HSpinner = HSpinner;

  // Auto-dismiss page preloader on page load
  function dismissPreloader() {
    const preloader = document.getElementById('hPreloader');
    if (preloader) {
      preloader.style.opacity = '0';
      preloader.style.visibility = 'hidden';
      setTimeout(() => {
        if (preloader.parentNode) preloader.parentNode.removeChild(preloader);
      }, 400);
    }
  }

  if (document.readyState === 'complete') {
    setTimeout(dismissPreloader, 80);
  } else {
    window.addEventListener('load', () => setTimeout(dismissPreloader, 100));
    setTimeout(dismissPreloader, 1200); // Safety fallback
  }

  // Auto-bind button spinner on standard form submissions
  document.addEventListener('submit', function (e) {
    const form = e.target;
    if (form.hasAttribute('data-no-spinner') || e.defaultPrevented) return;
    const submitBtn = form.querySelector('button[type="submit"]:not(.no-spinner), input[type="submit"]:not(.no-spinner)');
    if (submitBtn && !submitBtn.classList.contains('is-loading')) {
      submitBtn.classList.add('is-loading');
      // Auto reset after 10s if form doesn't navigate away
      setTimeout(() => submitBtn.classList.remove('is-loading'), 10000);
    }
  });

  // Handle elements with data-hloader
  document.addEventListener('click', function (e) {
    const trigger = e.target.closest('[data-hloader]');
    if (trigger) {
      const msg = trigger.getAttribute('data-hloader') || 'Loading...';
      const isDark = trigger.getAttribute('data-hloader-dark') === 'true';
      HLoader.show(msg, isDark);
    }
  });

})(typeof window !== 'undefined' ? window : this);
