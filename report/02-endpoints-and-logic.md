# 02 — Endpoints & Business Logic Audit

## Route Inventory (107 Total Routes)

| Group | Routes | Middleware | Notes |
| --- | --- | --- | --- |
| **Public Pages** | `/`, `/about`, `/templates`, `/pricing`, `/blog`, `/blog/{slug}`, `/contact`, `/privacy`, `/terms`, legacy `*.html` redirects | `web` | Clean; `*.html` routes return `301` redirects |
| **Auth & OAuth** | `/login`, `/register`, `/logout`, `/forgot-password`, `/reset-password/{token}`, `/auth/google*`, `/auth/linkedin*` | `web` | Missing `throttle:` on login/register/reset |
| **Guest Builders** | `/editor`, `/editor/guest`, `/guest/save-draft`, `/cover-letter`, `/cover-letter/export-pdf` | `web` | `/editor/export-pdf` now requires `auth`; `/cover-letter/export-pdf` is still unauthenticated |
| **Authenticated App** | `/resumes*`, `/dashboard`, `/cover-letters*`, `/account*`, `/reviews`, `/checkout*`, `/billing/*` | `web`, `auth` | `/checkout-success` lacks server-side payment verification |
| **Webhooks** | `POST /webhook/dodo`, `POST /api/dodo/webhook` | CSRF-exempt | Duplicate webhook handlers (see Logic Bug #2) |
| **Admin Backoffice** | `/admin`, `/admin/users*`, `/admin/resumes*`, `/admin/blog*`, `/admin/contacts*`, `/admin/reviews*`, `/admin/subscribers*`, `/admin/import*` | `web`, `auth`, `admin` | Properly gated by `AdminMiddleware` |

---

## Business Logic Issues Found

### 1. Single Template Pass Buyers Reset to `'classic'` on Create/Update
- **Location:** `app/Http/Controllers/ResumeController.php` (`create()` line 25, `update()` line 129)
- **Code:**
  ```php
  if ($template !== 'classic' && Auth::check() && !Auth::user()->isPro() && !Auth::user()->isAdmin()) {
      $template = 'classic';
  }
  ```
- **Bug:** A user who purchased a **Single Template Pass** (`unlocked_template_slugs = ['executive']`) has `isPro() === false`. When they create a resume with `?template=executive` or auto-save in the editor (`PUT /resumes/{resume}`), `ResumeController` silently resets their template back to `'classic'`.
- **Fix:** Replace `!$user->isPro() && !$user->isAdmin()` with `!$user->canUseTemplate($template)` (checking `isPro()`, `isAdmin()`, or `in_array($template, $user->unlocked_template_slugs ?? [], true)`).

### 2. Duplicate Dodo Webhook Endpoints with Divergent Behavior
- **Locations:**
  - `POST /webhook/dodo` → `BillingController::webhook()`
  - `POST /api/dodo/webhook` → `DodoWebhookController::handle()`
- **Differences:**
  - `DodoWebhookController` rejects requests when `DODO_PAYMENTS_WEBHOOK_SECRET` is empty; `BillingController::webhook()` does not.
  - `DodoWebhookController` updates `subscription_plan` and `is_pro` consistently; `BillingController::webhook()` does not set `is_pro = true` inside `handlePaymentSucceeded()`.
- **Fix:** Consolidate onto one webhook controller/handler and deprecate or alias the other route.

### 3. Orphaned Photo Files on Re-Upload
- **Location:** `app/Http/Controllers/ResumeController.php` (`uploadPhoto()`, lines 145–170)
- **Bug:** Uploading a new photo stores a new file in `storage/app/public/photos` without deleting the previous `photo_path` file from disk (unlike `AccountController::destroy()` which cleans up photos). Over time this leaks disk space.
- **Fix:** Delete the old local `/storage/photos/...` file when replacing it.

### 4. `ResumeController::update()` Allows Mass-Assignment of `photo_path`
- **Location:** `app/Http/Controllers/ResumeController.php` (line 115)
- **Bug:** `'photo_path' => 'nullable|string'` is accepted directly in `update()`, allowing clients to set arbitrary strings as `photo_path`.
- **Fix:** Remove `photo_path` from `update()` validation (only `uploadPhoto()` should set `photo_path`).

### 5. `checkout/{plan?}` Sandbox Simulator Accessible When Dodo Key Missing
- **Location:** `app/Http/Controllers/BillingController.php` (lines 73–74)
- **Note:** If `DODO_PAYMENTS_API_KEY` is ever accidentally empty in production, `/checkout` renders `checkout-sandbox.blade.php`. Guard sandbox mode behind `app()->environment('local', 'testing')` so production never falls back to a simulated payment form.
