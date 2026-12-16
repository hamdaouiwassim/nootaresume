# 03 — Frontend & UX Audit

## 1. XSS & DOM Sink Review

- **Core Renderers (`public/js/render.js`, `public/js/editor.js`, `public/js/documents.js`):**
  - User-supplied resume fields are consistently escaped via `esc()` before being interpolated into `innerHTML`.
  - Links in `render.js` (`line 176`) validate `^https?:\/\/` before rendering `<a href="...">`, preventing `javascript:` URI injection.
- **Admin Resume Modal (`resources/views/admin/resumes/index.blade.php`):**
  - Lines 548–550 assign `content.innerHTML = html` and `'Error: ' + err.message`. Ensure any user fields inside `html` are escaped before insertion.
- **Blog Content (`resources/views/pages/post.blade.php`):**
  - Line 41 outputs `{!! $post->content !!}` (Quill HTML from admin). Safe as long as admin accounts are trusted; server-side HTML sanitization is recommended as defense-in-depth.

---

## 2. CSS Architecture Split (Tailwind vs Custom CSS)

- **`layouts/app.blade.php` & `layouts/editor.blade.php`:**
  - Both layouts load `public/css/style.css` and `public/css/resume.css` directly (`asset(...)`) and do **not** include Vite/Tailwind (`@vite('resources/css/app.css')`).
  - **Impact:** Any component using Tailwind utility classes without inline/custom CSS fallbacks (such as `checkout-modal.blade.php` previously) will lose styling when rendered inside `layouts/editor.blade.php` or `layouts/app.blade.php`.
  - **Recommendation:** Keep shared components (`resources/views/components/*`) styled with classes defined in `public/css/style.css` or self-contained inline styles, and avoid relying on Tailwind utilities unless `@vite` is loaded.

---

## 3. Editor & Landing Page UX Status

- **Mobile-First Editor:** Refactored in `public/css/style.css` and all editor views (`editor.blade.php`, `editor-guest.blade.php`, `cover-letters/editor.blade.php`) using `100dvh`, wrapping `.editor-topbar-actions`, and unified `.show-preview` / `.is-previewing` toggles.
- **Paywall Modal:** `checkout-modal.blade.php` now uses self-contained fixed positioning, `Escape`/backdrop close, and mobile-safe grid sizing (`minmax(min(100%, 260px), 1fr)`), and is included in both `editor.blade.php` and `editor-guest.blade.php`.
- **Hero Live Preview:** `public/js/landing.js` uses a two-layer cross-fade (`crossfadeMount()`) and live `.cv-title` updates without DOM flicker.
- **Remaining UX Note:** Cover Letter guest editor (`/cover-letter`) currently still allows unauthenticated PDF export (`POST /cover-letter/export-pdf`), unlike the Resume editor (`/editor`) which now requires authentication. Aligning Cover Letter export with the same auth/rate-limit policy is recommended.
