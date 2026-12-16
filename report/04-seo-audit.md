# 04 — SEO Best Practices Audit

**Audit Date:** 2026-12-16  
**Scope:** Crawlability, indexation, on-page metadata, social sharing tags, structured data, Core Web Vitals / render blocking, and content/template rendering.

---

## Summary Scorecard

| Area | Status | Notes |
| --- | --- | --- |
| **Title & Meta Descriptions** | Partial | Present on most pages, but missing custom `meta_description` on `/pricing` and `/` (uses generic default saying "33 polished templates" while `render.js` has 35). |
| **Canonical URLs (`rel="canonical"`)** | Missing | No `<link rel="canonical">` in `layouts/app.blade.php` or `layouts/editor.blade.php`; duplicate URLs (`/`, `/index.html` or query params `?template=`) are not canonicalized in HTML. |
| **Open Graph & Twitter Cards** | Missing | Zero `og:title`, `og:description`, `og:image`, `og:url`, `og:type`, or `twitter:card` tags across all views. Social shares on LinkedIn/X/Slack show no preview card. |
| **XML Sitemap (`sitemap.xml`)** | Missing | No static `public/sitemap.xml` or dynamic `/sitemap.xml` route for public pages & `/blog/{slug}` posts. |
| **`robots.txt`** | Weak | `public/robots.txt` has `User-agent: *` and empty `Disallow:` with no `Sitemap:` directive; private/utility routes (`/admin`, `/checkout*`, `/account`, `/resumes`) are not blocked or `noindex`ed. |
| **Structured Data (JSON-LD)** | Missing | No `SoftwareApplication`, `Organization`, `FAQPage` (for `/#faq` and `/pricing`), or `BlogPosting` (for `/blog/{slug}`) schema. |
| **Heading Hierarchy (`<h1>`)** | Good | Every public page has a single, descriptive `<h1>`. |
| **Core Web Vitals / LCP** | Needs Work | `#hPreloader` (`class="h-loader-overlay is-active"`) covers `100%` of the viewport on initial load, delaying First Contentful Paint / LCP; `dodopayments-checkout` CDN script is loaded on every public page even when unused; template previews on `/templates` and `/blog` are JS-rendered (`CVRender`), so crawlers without JS execution see empty containers. |

---

## Detailed Findings & Recommendations

### 1. [HIGH] Missing `sitemap.xml` and Incomplete `robots.txt`
- **Locations:** `public/robots.txt`, `routes/web.php`
- **Issues:**
  - No `sitemap.xml` exists to help search engines discover `/`, `/templates`, `/pricing`, `/cover-letter`, `/blog`, and dynamic `/blog/{slug}` articles.
  - `public/robots.txt` does not disallow `/admin`, `/checkout`, `/resumes`, `/account`, `/login`, `/register`, or `/editor`.
- **Recommendation:**
  - Add a dynamic `GET /sitemap.xml` route (caching for 1 hour) outputting public static routes + published `BlogPost` slugs with `<lastmod>`.
  - Update `public/robots.txt`:
    ```txt
    User-agent: *
    Disallow: /admin
    Disallow: /account
    Disallow: /resumes
    Disallow: /cover-letters
    Disallow: /checkout
    Disallow: /billing
    Sitemap: https://nootaresume.com/sitemap.xml
    ```
  - Add `<meta name="robots" content="noindex, nofollow">` on auth (`login`, `register`, `forgot-password`, `reset-password`), checkout, and editor views.

### 2. [HIGH] Missing Canonical Tags, Open Graph (`og:*`), and Twitter Cards
- **Location:** `resources/views/layouts/app.blade.php` (lines 14–16)
- **Issues:**
  - Without `<link rel="canonical" href="{{ url()->current() }}">`, URLs with tracking/filter query parameters (`?utm_source=...`, `?template=...`) can dilute link equity.
  - Sharing `/`, `/templates`, `/pricing`, or `/blog/{slug}` on LinkedIn, X, or WhatsApp produces no rich title/description/image preview.
- **Recommendation:** Add `@yield('canonical', url()->current())`, `og:type`, `og:title`, `og:description`, `og:url`, `og:image` (defaulting to a `1200x630` OG banner, overridden by `$post->featured_image` on blog posts), and `twitter:card="summary_large_image"` in `layouts/app.blade.php`.

### 3. [MEDIUM] Missing Structured Data (`application/ld+json`)
- **Locations:** `resources/views/pages/home.blade.php`, `pricing.blade.php`, `post.blade.php`
- **Recommendation:**
  - **Home (`/`):** `SoftwareApplication` + `Organization` + `FAQPage` (matching the 6 visible FAQ items).
  - **Pricing (`/pricing`):** `FAQPage` + `Offer` items (`$0`, `$6.99`, `$29`).
  - **Blog Posts (`/blog/{slug}`):** `BlogPosting` with `headline`, `description`, `datePublished`, `dateModified`, `author`, and `image`.

### 4. [MEDIUM] LCP / Render-Blocking Preloader & Unnecessary Global Scripts
- **Locations:** `resources/views/layouts/app.blade.php` (lines 25, 32–39)
- **Issues:**
  - `<div id="hPreloader" class="h-loader-overlay is-active" style="position: fixed; inset: 0; z-index: 99999; ...">` paints an opaque overlay over the entire page until JS (`h-loader.js`) hides it, which can hurt **Largest Contentful Paint (LCP)** and Googlebot visual rendering.
  - `<script src="https://cdn.jsdelivr.net/npm/dodopayments-checkout@latest/dist/index.js"></script>` loads synchronously on every public page (home, blog, about, privacy, terms) even though checkout is only triggered on `/pricing`, `/checkout`, `/account`, and editors.
- **Recommendation:**
  - Remove `is-active` from `#hPreloader` on public marketing pages (keep the preloader only for navigation transitions or heavy editor views).
  - Load `dodopayments-checkout` with `defer` or only on pages that use `openDodoCheckout`.

### 5. [LOW] Meta Description & Copy Consistency
- **Locations:** `resources/views/layouts/app.blade.php` (line 15), `resources/views/pages/templates.blade.php` (line 4), `resources/views/pages/pricing.blade.php`
- **Issues:**
  - Default `meta_description` and `templates.blade.php` say `"33 polished templates"` / `"33 professional resume templates"`, while `home.blade.php` says `"35+"` and `public/js/render.js` defines 35 templates.
  - `pricing.blade.php` has no `@section('meta_description', ...)`, so it inherits the generic homepage description instead of a pricing-focused snippet.
  - `blog.blade.php` and `templates.blade.php` rely heavily on JS (`public/js/blog.js`, `public/js/templates.js`) to populate cards; server-rendering blog cards (like `blog` already has `$posts` in `BlogController`?) or providing `<noscript>`/SSR content improves indexation of `/templates`.
