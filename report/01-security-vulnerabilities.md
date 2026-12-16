# 01 — Security & Vulnerability Findings

All findings below were verified directly against the current codebase.

---

## [CRITICAL-01] Unverified Payment Fulfillment via `GET /checkout-success`

- **Location:** `app/Http/Controllers/BillingController.php` (`success()`, lines 136–199), `routes/web.php` (`checkout.success`)
- **Description:** `BillingController::success()` reads `plan`, `template_slug`, `payment_id`, `subscription_id`, and `customer_id` directly from URL query parameters and immediately provisions entitlements (`has_lifetime_access = true`, `is_pro = true`, `pro_expires_at = now()->addYear()`, `ai_credits += 150`, or `unlocked_template_slugs[]`) without verifying any payment status with the Dodo Payments API.
- **Impact:** Any authenticated user can visit `/checkout-success?plan=lifetime` or `/checkout-success?plan=annual` directly to grant themselves full Pro/Lifetime access and unlimited AI credits for free.
- **Remediation:**
  1. Do **not** provision entitlements from untrusted query parameters in `success()`.
  2. Either rely exclusively on the signed Dodo webhook (`payment.succeeded` / `subscription.active`) for entitlement provisioning and have `success()` only display a confirmation/polling status, **or** query the Dodo Payments API (`GET /payments/{payment_id}` or `GET /checkouts/{session_id}`) server-side to verify `status === 'succeeded'` and matching `metadata.user_id` before updating the user.

---

## [HIGH-01] Webhook Signature Verification Bypass When Secret Is Empty

- **Location:** `app/Services/DodoPaymentsService.php` (`verifyWebhookSignature()`, lines 96–107), `app/Http/Controllers/BillingController.php` (`webhook()`, lines 260–270)
- **Description:** `DodoPaymentsService::verifyWebhookSignature()` returns `true` when `DODO_PAYMENTS_WEBHOOK_SECRET` is empty (`if (empty($secret)) { return true; }`). While `DodoWebhookController::handle()` explicitly checks `empty($secret)` before calling `verifyWebhookSignature()`, `BillingController::webhook()` (`POST /webhook/dodo`) does **not**.
- **Impact:** If `DODO_PAYMENTS_WEBHOOK_SECRET` is ever unset or cleared in production, any unauthenticated attacker can POST forged `payment.succeeded` payloads to `/webhook/dodo` and unlock Pro/Annual/Lifetime access for any user.
- **Remediation:** Return `false` when `empty($secret)` in `DodoPaymentsService::verifyWebhookSignature()` (or gate any skip strictly on `app()->environment('local', 'testing')`).

---

## [HIGH-02] Potential SSRF / Internal Network Probe via Headless Chrome (`Browsershot`)

- **Location:** `app/Services/ResumePdfService.php` (`inlineLocalPhoto()`, lines 120–154), `app/Http/Controllers/ResumeController.php` (`update()`, lines 114–115), `resources/views/resumes/pdf.blade.php`
- **Description:** Users can supply arbitrary `data.personal.photo` (and `photo_path`) strings in `ResumeController::update()` and `ResumeExportController::exportGuest()`. `ResumePdfService::inlineLocalPhoto()` only converts local `/storage/...` image files to base64; any `http://...` or `https://...` URL is passed straight into the HTML rendered by Headless Chrome (`Browsershot`).
- **Impact:** When Headless Chrome renders the resume HTML to PDF, it will fetch external/internal `http://` URLs (e.g., cloud metadata endpoints like `169.254.169.254` or internal localhost services), creating a Server-Side Request Forgery (SSRF) vector.
- **Remediation:**
  1. Only allow `data:image/(png|jpeg|webp);base64,...` or local `/storage/photos/...` paths in `data.personal.photo` and `photo_path`.
  2. Strip or reject `http://`, `https://`, `file://`, and `//` photo URLs before rendering HTML for Browsershot (or enable Chrome's `--host-resolver-rules` / request interception to block private IP ranges).

---

## [MEDIUM-01] Missing Ownership Guard on `user_id === null` Resumes (IDOR)

- **Location:** `app/Http/Controllers/ResumeController.php` (`edit`, `update`, `uploadPhoto`, `duplicate`, `destroy`, `exportJson`, `exportTxt` — lines 71, 105, 147, 174, 187, 205, 222)
- **Description:** Ownership checks use `if ($resume->user_id && $resume->user_id !== Auth::id())`. Because `$resume->user_id` is truthy-checked first, any resume record with `user_id === null` bypasses the ownership check.
- **Impact:** Any authenticated user can read, modify, export, or delete any orphaned resume whose `user_id` is `null`.
- **Remediation:** Replace with `if ((int) $resume->user_id !== (int) Auth::id() && ! Auth::user()?->isAdmin())` (and ensure `Resume::user_id` is always set on creation).

---

## [MEDIUM-02] Unauthenticated & Unthrottled Headless Chrome PDF Export on Cover Letters

- **Location:** `routes/web.php` (`POST /cover-letter/export-pdf`), `app/Http/Controllers/CoverLetterController.php` (`exportGuestPdf()`, lines 158–178)
- **Description:** `POST /cover-letter/export-pdf` is publicly accessible without authentication or rate limiting and spawns a Headless Chrome (`Browsershot`) process per request.
- **Impact:** Repeated unauthenticated requests can exhaust server CPU/RAM (Denial of Service).
- **Remediation:** Apply `throttle:10,1` (or require authentication as done for `editor.export.pdf`).

---

## [MEDIUM-03] Missing Rate Limiting on Authentication & Public Form Endpoints

- **Location:** `routes/web.php` (`/login`, `/register`, `/forgot-password`, `/reset-password`, `/contact`, `/subscribe`, `/reviews`)
- **Description:** None of the authentication or public submission routes have `throttle:` middleware configured.
- **Impact:** Susceptible to credential stuffing / brute-force login attempts, password-reset email flooding, and newsletter/contact/review spam.
- **Remediation:** Add Laravel's built-in rate limiters, e.g. `->middleware('throttle:10,1')` on `/login`, `/register`, `/forgot-password`, and `->middleware('throttle:5,1')` on `/contact`, `/subscribe`, `/reviews`.

---

## [MEDIUM-04] Double AI Credit Grant Between `/checkout-success` and Webhook

- **Location:** `app/Http/Controllers/BillingController.php` (`success()` and `handlePaymentSucceeded()`), `app/Http/Controllers/DodoWebhookController.php`
- **Description:** Both `BillingController::success()` and the `payment.succeeded` webhook add `+50` (Sprint) or `+150` (Annual) AI credits without idempotency tracking on `payment_id`.
- **Impact:** Legitimate buyers receive double AI credits (and double Sprint/Annual duration if `addDays(14)` / `addYear()` runs twice).
- **Remediation:** Store processed `dodo_payment_id`s (or check `$user->dodo_payment_id !== $paymentId`) and provision entitlements in one authoritative place (the webhook or verified session handler).

---

## [LOW-01] CSV Formula Injection in Subscriber Export

- **Location:** `app/Http/Controllers/Admin/AdminSubscriberController.php` (`export()`, lines 47–69)
- **Description:** `fputcsv()` writes `$sub->email` directly without neutralizing leading `=`, `+`, `-`, `@`, `\t`, or `\r` characters.
- **Remediation:** Prefix values starting with `=`, `+`, `-`, `@` with a single quote (`'`) or tab before writing to CSV.

---

## [LOW-02] Minimum Password Length of 6 Characters

- **Location:** `app/Http/Controllers/AuthController.php` (line 61), `app/Http/Controllers/AccountController.php` (line 54), `app/Http/Controllers/PasswordResetController.php` (line 59)
- **Description:** Uses `Password::min(6)`.
- **Remediation:** Increase to `Password::min(8)` (or `Password::defaults()`).

---

## [LOW-03] Unescaped Blog HTML Rendering (`{!! $post->content !!}`)

- **Location:** `resources/views/pages/post.blade.php` (line 41)
- **Description:** Renders Quill rich-text HTML unescaped. Because only admins can create/edit blog posts, risk is low, but if an admin account is compromised it becomes stored XSS.
- **Remediation:** Sanitize HTML on save using an allowlist sanitizer (e.g., `stevebauman/purify` or `symfony/html-sanitizer`).
