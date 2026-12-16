# NootaResume — Full Application Audit Report

**Audit Date:** 2026-12-16  
**Scope:** All 107 application routes, controllers, models, services, Blade views, client-side JS, authentication/authorization, billing/webhooks, and PDF export pipeline.

---

## Executive Summary

NootaResume has a clean Laravel 13 architecture with solid escaping in its core JS renderers (`esc()` in `public/js/render.js` and `public/js/editor.js`), proper CSRF protection on web routes, and role-based admin middleware (`AdminMiddleware`). However, the audit identified **1 Critical**, **2 High**, **5 Medium**, and **4 Low** security and business-logic issues that should be addressed—most urgently in payment fulfillment and resume template entitlement checks.

### Risk Matrix

| Severity | Count | Key Findings |
| --- | --- | --- |
| **Critical** | 1 | Unverified payment fulfillment on `GET /checkout-success` (`BillingController::success`) |
| **High** | 2 | Empty webhook secret bypass in `BillingController::webhook`; SSRF via unvalidated photo URLs in Headless Chrome (`Browsershot`) |
| **Medium** | 5 | Single-template buyers reset to `classic` in `ResumeController::create/update`; `user_id === null` IDOR in `ResumeController`; unauthenticated/unthrottled `POST /cover-letter/export-pdf` DoS; missing `throttle:` on auth/public POST endpoints; double AI credit grant on `success` + webhook |
| **Low** | 4 | Duplicate webhook handlers (`/webhook/dodo` vs `/api/dodo/webhook`); CSV formula injection in `AdminSubscriberController::export`; orphaned photo files on re-upload; 6-char minimum password policy |

---

## Report Index

1. [01-security-vulnerabilities.md](./01-security-vulnerabilities.md) — Security findings, affected files/lines, impact, and remediations.
2. [02-endpoints-and-logic.md](./02-endpoints-and-logic.md) — Complete route map (107 routes) and business-logic bugs.
3. [03-frontend-and-ux.md](./03-frontend-and-ux.md) — Frontend XSS/DOM sink review, CSS/Tailwind split, and UX notes.
4. [04-seo-audit.md](./04-seo-audit.md) — SEO best practices audit (crawlability, canonicals, OG/Twitter tags, structured data, and LCP).

---

## Top Priority Action Plan

1. **Fix `BillingController::success()` immediately:** Never trust query parameters (`?plan=annual` / `?plan=lifetime`) to grant Pro access or AI credits. Rely on the signed Dodo webhook (`payment.succeeded`) or verify the `session_id` / `payment_id` directly against the Dodo Payments REST API.
2. **Reject empty `DODO_PAYMENTS_WEBHOOK_SECRET` in `DodoPaymentsService::verifyWebhookSignature()`:** Return `false` when the secret is empty (outside local/testing) so `/webhook/dodo` cannot accept forged payloads.
3. **Fix `ResumeController::create()` and `update()` for Single Template Pass buyers:** Check `unlocked_template_slugs` (or `$user->canDownloadTemplate($template)`) instead of resetting non-Pro users to `'classic'`.
4. **Sanitize `data.personal.photo` and `photo_path`:** Reject non-local/private-network URLs before passing HTML to Headless Chrome (`Browsershot`).
5. **Add rate limiting (`throttle:`):** Protect `/login`, `/register`, `/forgot-password`, `/contact`, `/subscribe`, `/reviews`, and `/cover-letter/export-pdf`.
