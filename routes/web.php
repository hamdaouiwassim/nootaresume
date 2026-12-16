<?php

use App\Http\Controllers\AboutController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\CoverLetterController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\PricingController;
use App\Http\Controllers\ResumeController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SubscriberController;
use App\Http\Controllers\TemplateController;
use App\Http\Controllers\WorkCertificateController;
use Illuminate\Support\Facades\Route;

// Public Pages
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/templates', [TemplateController::class, 'index'])->name('templates.index');
Route::get('/pricing', [PricingController::class, 'index'])->name('pricing');
Route::get('/about', [AboutController::class, 'index'])->name('about');
Route::post('/subscribe', [SubscriberController::class, 'subscribe'])->name('newsletter.subscribe');

// Blog
Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('blog.show');

// Contact & Legal
Route::get('/contact', [ContactController::class, 'show'])->name('contact.show');
Route::post('/contact', [ContactController::class, 'send'])->name('contact.send');
Route::get('/privacy', [LegalController::class, 'privacy'])->name('privacy');
Route::get('/terms', [LegalController::class, 'terms'])->name('terms');

// Authentication
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);

    // Social OAuth
    Route::get('/auth/google', [\App\Http\Controllers\SocialAuthController::class, 'redirectToGoogle'])->name('auth.google');
    Route::get('/auth/google/callback', [\App\Http\Controllers\SocialAuthController::class, 'handleGoogleCallback']);
    Route::get('/auth/linkedin', [\App\Http\Controllers\SocialAuthController::class, 'redirectToLinkedin'])->name('auth.linkedin');
    Route::get('/auth/linkedin/callback', [\App\Http\Controllers\SocialAuthController::class, 'handleLinkedinCallback']);

    // Password Reset
    Route::get('/forgot-password', [\App\Http\Controllers\PasswordResetController::class, 'showForgotForm'])->name('password.request');
    Route::post('/forgot-password', [\App\Http\Controllers\PasswordResetController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [\App\Http\Controllers\PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [\App\Http\Controllers\PasswordResetController::class, 'resetPassword'])->name('password.update');
});
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Legacy Static HTML Redirects (backward compatibility for cached links and bookmarks)
Route::get('/index.html', function () { return redirect()->route('home', [], 301); });
Route::get('/templates.html', function () { return redirect()->route('templates.index', [], 301); });
Route::get('/editor.html', function (\Illuminate\Http\Request $request) {
    if ($id = $request->query('id')) {
        if (\Illuminate\Support\Facades\Auth::check()) {
            return redirect()->route('resumes.edit', ['resume' => $id]);
        }
    }
    if ($template = $request->query('template')) {
        return redirect()->route('resumes.create', $request->query());
    }
    return redirect()->route('editor', $request->query());
});
Route::get('/dashboard.html', function () { return redirect()->route('resumes.index', [], 301); });
Route::get('/resumes.html', function () { return redirect()->route('resumes.index', [], 301); });
Route::get('/account.html', function () { return redirect()->route('account.index', [], 301); });
Route::get('/blog.html', function () { return redirect()->route('blog.index', [], 301); });
Route::get('/post.html', function (\Illuminate\Http\Request $request) {
    if ($slug = $request->query('slug')) {
        return redirect()->route('blog.show', ['slug' => $slug], 301);
    }
    return redirect()->route('blog.index', [], 301);
});
Route::get('/contact.html', function () { return redirect()->route('contact.show', [], 301); });
Route::get('/pricing.html', function () { return redirect()->route('pricing', [], 301); });
Route::get('/about.html', function () { return redirect()->route('about', [], 301); });
Route::get('/privacy.html', function () { return redirect()->route('privacy', [], 301); });
Route::get('/terms.html', function () { return redirect()->route('terms', [], 301); });
Route::get('/login.html', function () { return redirect()->route('login', [], 301); });
Route::get('/register.html', function () { return redirect()->route('register', [], 301); });

// Guest & Starter Editor
Route::get('/editor', [ResumeController::class, 'guestEditor'])->name('editor');
Route::get('/editor/guest', [ResumeController::class, 'guestEditor'])->name('editor.guest');
Route::post('/guest/save-draft', [ResumeController::class, 'saveGuestDraft'])->name('resumes.save-guest-draft');
Route::post('/editor/export-pdf', [\App\Http\Controllers\ResumeExportController::class, 'exportGuest'])->name('editor.export.pdf');
Route::get('/cover-letter', [CoverLetterController::class, 'guest'])->name('cover-letters.guest');
Route::post('/cover-letter/export-pdf', [CoverLetterController::class, 'exportGuestPdf'])->name('cover-letters.export-guest.pdf');
Route::get('/work-certificate', [WorkCertificateController::class, 'guest'])->name('work-certificates.guest');
Route::post('/work-certificate/export-pdf', [WorkCertificateController::class, 'exportGuestPdf'])->name('work-certificates.export-guest.pdf');
Route::get('/resumes/create', [ResumeController::class, 'create'])->name('resumes.create');

// Authenticated App Routes
Route::middleware('auth')->group(function () {
    // Resumes Dashboard
    Route::get('/resumes', [ResumeController::class, 'index'])->name('resumes.index');
    Route::get('/dashboard', [ResumeController::class, 'index'])->name('dashboard');

    // Editor & Resume Operations
    Route::post('/resumes/import', [ResumeController::class, 'import'])->name('resumes.import');
    Route::get('/resumes/{resume}/edit', [ResumeController::class, 'edit'])->name('resumes.edit');
    Route::put('/resumes/{resume}', [ResumeController::class, 'update'])->name('resumes.update');
    Route::patch('/resumes/{resume}', [ResumeController::class, 'update']);
    Route::post('/resumes/{resume}/photo', [ResumeController::class, 'uploadPhoto'])->name('resumes.photo');
    Route::post('/resumes/{resume}/duplicate', [ResumeController::class, 'duplicate'])->name('resumes.duplicate');
    Route::delete('/resumes/{resume}', [ResumeController::class, 'destroy'])->name('resumes.destroy');
    Route::get('/resumes/{resume}/export/json', [ResumeController::class, 'exportJson'])->name('resumes.export.json');
    Route::get('/resumes/{resume}/export/txt', [ResumeController::class, 'exportTxt'])->name('resumes.export.txt');
    Route::get('/resumes/{resume}/export/pdf', [\App\Http\Controllers\ResumeExportController::class, 'export'])->name('resumes.export.pdf');

    // Cover Letters
    Route::get('/cover-letters', [CoverLetterController::class, 'index'])->name('cover-letters.index');
    Route::get('/cover-letters/create', [CoverLetterController::class, 'create'])->name('cover-letters.create');
    Route::get('/cover-letters/{coverLetter}/edit', [CoverLetterController::class, 'edit'])->name('cover-letters.edit');
    Route::put('/cover-letters/{coverLetter}', [CoverLetterController::class, 'update'])->name('cover-letters.update');
    Route::post('/cover-letters/{coverLetter}/duplicate', [CoverLetterController::class, 'duplicate'])->name('cover-letters.duplicate');
    Route::delete('/cover-letters/{coverLetter}', [CoverLetterController::class, 'destroy'])->name('cover-letters.destroy');
    Route::get('/cover-letters/{coverLetter}/export/pdf', [CoverLetterController::class, 'exportPdf'])->name('cover-letters.export.pdf');

    // Work Certificates
    Route::get('/work-certificates', [WorkCertificateController::class, 'index'])->name('work-certificates.index');
    Route::get('/work-certificates/create', [WorkCertificateController::class, 'create'])->name('work-certificates.create');
    Route::get('/work-certificates/{workCertificate}/edit', [WorkCertificateController::class, 'edit'])->name('work-certificates.edit');
    Route::put('/work-certificates/{workCertificate}', [WorkCertificateController::class, 'update'])->name('work-certificates.update');
    Route::post('/work-certificates/{workCertificate}/duplicate', [WorkCertificateController::class, 'duplicate'])->name('work-certificates.duplicate');
    Route::delete('/work-certificates/{workCertificate}', [WorkCertificateController::class, 'destroy'])->name('work-certificates.destroy');
    Route::get('/work-certificates/{workCertificate}/export/pdf', [WorkCertificateController::class, 'exportPdf'])->name('work-certificates.export.pdf');

    // Account Settings
    Route::get('/account', [AccountController::class, 'index'])->name('account.index');
    Route::put('/account/profile', [AccountController::class, 'updateProfile'])->name('account.profile');
    Route::put('/account/password', [AccountController::class, 'updatePassword'])->name('account.password');
    Route::delete('/account', [AccountController::class, 'destroy'])->name('account.destroy');

    // Reviews
    Route::post('/reviews', [ReviewController::class, 'store'])->name('reviews.store');

    // Dodo Payments Checkout & Subscriptions
    Route::get('/checkout/{plan?}', [BillingController::class, 'checkout'])->name('checkout');
    Route::post('/checkout/session', [BillingController::class, 'createSession'])->name('checkout.session');
    Route::get('/checkout-success', [BillingController::class, 'success'])->name('checkout.success');
    Route::get('/checkout-cancel', [BillingController::class, 'cancel'])->name('checkout.cancel');
    Route::get('/billing/portal', [BillingController::class, 'portal'])->name('billing.portal');
    Route::post('/billing/cancel', [BillingController::class, 'cancelSubscription'])->name('billing.cancel');
});

// Dodo Payments Webhook (CSRF-exempt)
Route::post('/webhook/dodo', [BillingController::class, 'webhook'])->name('webhook.dodo');

// Admin Backoffice
Route::prefix('admin')->middleware(['auth', 'admin'])->as('admin.')->group(function () {
    Route::get('/', [\App\Http\Controllers\Admin\AdminDashboardController::class, 'index'])->name('dashboard');
    
    // Users
    Route::get('/users', [\App\Http\Controllers\Admin\AdminUserController::class, 'index'])->name('users.index');
    Route::patch('/users/{user}/toggle-pro', [\App\Http\Controllers\Admin\AdminUserController::class, 'togglePro'])->name('users.toggle-pro');
    Route::patch('/users/{user}/toggle-admin', [\App\Http\Controllers\Admin\AdminUserController::class, 'toggleAdmin'])->name('users.toggle-admin');

    // Generated CVs & Resumes (Admin)
    Route::get('/resumes', [\App\Http\Controllers\Admin\AdminResumeController::class, 'index'])->name('resumes.index');
    Route::get('/resumes/{resume}', [\App\Http\Controllers\Admin\AdminResumeController::class, 'show'])->name('resumes.show');
    Route::delete('/resumes/{resume}', [\App\Http\Controllers\Admin\AdminResumeController::class, 'destroy'])->name('resumes.destroy');
    Route::get('/resumes/{resume}/export-json', [\App\Http\Controllers\Admin\AdminResumeController::class, 'downloadJson'])->name('resumes.export-json');
    Route::get('/resumes/{resume}/export-txt', [\App\Http\Controllers\Admin\AdminResumeController::class, 'downloadTxt'])->name('resumes.export-txt');

    // Blog Posts
    Route::get('/blog', [\App\Http\Controllers\Admin\AdminBlogController::class, 'index'])->name('blog.index');
    Route::get('/blog/create', [\App\Http\Controllers\Admin\AdminBlogController::class, 'create'])->name('blog.create');
    Route::post('/blog', [\App\Http\Controllers\Admin\AdminBlogController::class, 'store'])->name('blog.store');
    Route::get('/blog/{post}/edit', [\App\Http\Controllers\Admin\AdminBlogController::class, 'edit'])->name('blog.edit');
    Route::put('/blog/{post}', [\App\Http\Controllers\Admin\AdminBlogController::class, 'update'])->name('blog.update');
    Route::patch('/blog/{post}/toggle-status', [\App\Http\Controllers\Admin\AdminBlogController::class, 'toggleStatus'])->name('blog.toggle-status');
    Route::delete('/blog/{post}', [\App\Http\Controllers\Admin\AdminBlogController::class, 'destroy'])->name('blog.destroy');

    // Contact Inquiries
    Route::get('/contacts', [\App\Http\Controllers\Admin\AdminContactController::class, 'index'])->name('contacts.index');
    Route::get('/contacts/{contact}', [\App\Http\Controllers\Admin\AdminContactController::class, 'show'])->name('contacts.show');
    Route::delete('/contacts/{contact}', [\App\Http\Controllers\Admin\AdminContactController::class, 'destroy'])->name('contacts.destroy');

    // Reviews Moderation
    Route::get('/reviews', [\App\Http\Controllers\Admin\AdminReviewController::class, 'index'])->name('reviews.index');
    Route::patch('/reviews/{review}/toggle-public', [\App\Http\Controllers\Admin\AdminReviewController::class, 'togglePublic'])->name('reviews.toggle-public');
    Route::delete('/reviews/{review}', [\App\Http\Controllers\Admin\AdminReviewController::class, 'destroy'])->name('reviews.destroy');

    // Newsletter Subscribers
    Route::get('/subscribers', [\App\Http\Controllers\Admin\AdminSubscriberController::class, 'index'])->name('subscribers.index');
    Route::get('/subscribers/export', [\App\Http\Controllers\Admin\AdminSubscriberController::class, 'export'])->name('subscribers.export');
    Route::patch('/subscribers/{subscriber}/toggle-active', [\App\Http\Controllers\Admin\AdminSubscriberController::class, 'toggleActive'])->name('subscribers.toggle-active');
    Route::delete('/subscribers/{subscriber}', [\App\Http\Controllers\Admin\AdminSubscriberController::class, 'destroy'])->name('subscribers.destroy');

    // Legacy Database Import (Admin Only)
    Route::get('/import', [\App\Http\Controllers\Admin\AdminImportController::class, 'index'])->name('import.index');
    Route::post('/import/analyze', [\App\Http\Controllers\Admin\AdminImportController::class, 'analyze'])->name('import.analyze');
    Route::post('/import', [\App\Http\Controllers\Admin\AdminImportController::class, 'import'])->name('import.process');
});
