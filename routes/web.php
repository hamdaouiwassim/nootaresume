<?php

use App\Http\Controllers\AboutController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\AdminBlogController;
use App\Http\Controllers\Admin\AdminContactController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminImportController;
use App\Http\Controllers\Admin\AdminResumeController;
use App\Http\Controllers\Admin\AdminReviewController;
use App\Http\Controllers\Admin\AdminSubscriberController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\CoverLetterController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PricingController;
use App\Http\Controllers\ResumeController;
use App\Http\Controllers\ResumeExportController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\SocialAuthController;
use App\Http\Controllers\SubscriberController;
use App\Http\Controllers\TemplateController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Public Pages
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::get('/templates', [TemplateController::class, 'index'])->name('templates.index');
Route::get('/pricing', [PricingController::class, 'index'])->name('pricing');
Route::get('/about', [AboutController::class, 'index'])->name('about');
Route::post('/subscribe', [SubscriberController::class, 'subscribe'])->name('newsletter.subscribe')->middleware('throttle:5,1');

// Blog
Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('blog.show');

// Contact & Legal
Route::get('/contact', [ContactController::class, 'show'])->name('contact.show');
Route::post('/contact', [ContactController::class, 'send'])->name('contact.send')->middleware('throttle:5,1');
Route::get('/privacy', [LegalController::class, 'privacy'])->name('privacy');
Route::get('/terms', [LegalController::class, 'terms'])->name('terms');

// Authentication
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');

    // Social OAuth
    Route::get('/auth/google', [SocialAuthController::class, 'redirectToGoogle'])->name('auth.google');
    Route::get('/auth/google/callback', [SocialAuthController::class, 'handleGoogleCallback']);
    Route::get('/auth/linkedin', [SocialAuthController::class, 'redirectToLinkedin'])->name('auth.linkedin');
    Route::get('/auth/linkedin/callback', [SocialAuthController::class, 'handleLinkedinCallback']);

    // Password Reset
    Route::get('/forgot-password', [PasswordResetController::class, 'showForgotForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])->name('password.email')->middleware('throttle:10,1');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'resetPassword'])->name('password.update')->middleware('throttle:10,1');
});
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Legacy Static HTML Redirects (backward compatibility for cached links and bookmarks)
Route::get('/index.html', function () {
    return redirect()->route('home', [], 301);
});
Route::get('/templates.html', function () {
    return redirect()->route('templates.index', [], 301);
});
Route::get('/editor.html', function (Request $request) {
    if ($id = $request->query('id')) {
        if (Auth::check()) {
            return redirect()->route('resumes.edit', ['resume' => $id]);
        }
    }
    if ($template = $request->query('template')) {
        return redirect()->route('resumes.create', $request->query());
    }

    return redirect()->route('editor', $request->query());
});
Route::get('/dashboard.html', function () {
    return redirect()->route('resumes.index', [], 301);
});
Route::get('/resumes.html', function () {
    return redirect()->route('resumes.index', [], 301);
});
Route::get('/account.html', function () {
    return redirect()->route('account.index', [], 301);
});
Route::get('/blog.html', function () {
    return redirect()->route('blog.index', [], 301);
});
Route::get('/post.html', function (Request $request) {
    if ($slug = $request->query('slug')) {
        return redirect()->route('blog.show', ['slug' => $slug], 301);
    }

    return redirect()->route('blog.index', [], 301);
});
Route::get('/contact.html', function () {
    return redirect()->route('contact.show', [], 301);
});
Route::get('/pricing.html', function () {
    return redirect()->route('pricing', [], 301);
});
Route::get('/about.html', function () {
    return redirect()->route('about', [], 301);
});
Route::get('/privacy.html', function () {
    return redirect()->route('privacy', [], 301);
});
Route::get('/terms.html', function () {
    return redirect()->route('terms', [], 301);
});
Route::get('/login.html', function () {
    return redirect()->route('login', [], 301);
});
Route::get('/register.html', function () {
    return redirect()->route('register', [], 301);
});

// Guest & Starter Editor
Route::get('/editor', [ResumeController::class, 'guestEditor'])->name('editor');
Route::get('/editor/guest', [ResumeController::class, 'guestEditor'])->name('editor.guest');
Route::post('/guest/save-draft', [ResumeController::class, 'saveGuestDraft'])->name('resumes.save-guest-draft');
Route::get('/cover-letter', [CoverLetterController::class, 'guest'])->name('cover-letters.guest');
Route::get('/resumes/create', [ResumeController::class, 'create'])->name('resumes.create');

// Authenticated App Routes
Route::middleware('auth')->group(function () {
    // Resumes Dashboard
    Route::get('/resumes', [ResumeController::class, 'index'])->name('resumes.index');
    Route::get('/dashboard', [ResumeController::class, 'index'])->name('dashboard');

    // Editor & Resume Operations
    Route::post('/editor/export-pdf', [ResumeExportController::class, 'exportGuest'])->name('editor.export.pdf');
    Route::post('/resumes/import', [ResumeController::class, 'import'])->name('resumes.import');
    Route::get('/resumes/{resume}/edit', [ResumeController::class, 'edit'])->name('resumes.edit');
    Route::put('/resumes/{resume}', [ResumeController::class, 'update'])->name('resumes.update');
    Route::patch('/resumes/{resume}', [ResumeController::class, 'update']);
    Route::post('/resumes/{resume}/photo', [ResumeController::class, 'uploadPhoto'])->name('resumes.photo');
    Route::post('/resumes/{resume}/duplicate', [ResumeController::class, 'duplicate'])->name('resumes.duplicate');
    Route::delete('/resumes/{resume}', [ResumeController::class, 'destroy'])->name('resumes.destroy');
    Route::get('/resumes/{resume}/export/json', [ResumeController::class, 'exportJson'])->name('resumes.export.json');
    Route::get('/resumes/{resume}/export/txt', [ResumeController::class, 'exportTxt'])->name('resumes.export.txt');
    Route::get('/resumes/{resume}/export/pdf', [ResumeExportController::class, 'export'])->name('resumes.export.pdf');

    // Cover Letters
    Route::post('/cover-letter/export-pdf', [CoverLetterController::class, 'exportGuestPdf'])->name('cover-letters.export-guest.pdf')->middleware('throttle:10,1');
    Route::get('/cover-letters', [CoverLetterController::class, 'index'])->name('cover-letters.index');
    Route::get('/cover-letters/create', [CoverLetterController::class, 'create'])->name('cover-letters.create');
    Route::get('/cover-letters/{coverLetter}/edit', [CoverLetterController::class, 'edit'])->name('cover-letters.edit');
    Route::put('/cover-letters/{coverLetter}', [CoverLetterController::class, 'update'])->name('cover-letters.update');
    Route::post('/cover-letters/{coverLetter}/duplicate', [CoverLetterController::class, 'duplicate'])->name('cover-letters.duplicate');
    Route::delete('/cover-letters/{coverLetter}', [CoverLetterController::class, 'destroy'])->name('cover-letters.destroy');
    Route::get('/cover-letters/{coverLetter}/export/pdf', [CoverLetterController::class, 'exportPdf'])->name('cover-letters.export.pdf');

    // Account Settings
    Route::get('/account', [AccountController::class, 'index'])->name('account.index');
    Route::put('/account/profile', [AccountController::class, 'updateProfile'])->name('account.profile');
    Route::put('/account/password', [AccountController::class, 'updatePassword'])->name('account.password');
    Route::delete('/account', [AccountController::class, 'destroy'])->name('account.destroy');

    // Reviews
    Route::post('/reviews', [ReviewController::class, 'store'])->name('reviews.store')->middleware('throttle:5,1');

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
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

    // Users
    Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
    Route::patch('/users/{user}/toggle-pro', [AdminUserController::class, 'togglePro'])->name('users.toggle-pro');
    Route::patch('/users/{user}/toggle-admin', [AdminUserController::class, 'toggleAdmin'])->name('users.toggle-admin');

    // Generated CVs & Resumes (Admin)
    Route::get('/resumes', [AdminResumeController::class, 'index'])->name('resumes.index');
    Route::get('/resumes/{resume}', [AdminResumeController::class, 'show'])->name('resumes.show');
    Route::delete('/resumes/{resume}', [AdminResumeController::class, 'destroy'])->name('resumes.destroy');
    Route::get('/resumes/{resume}/export-json', [AdminResumeController::class, 'downloadJson'])->name('resumes.export-json');
    Route::get('/resumes/{resume}/export-txt', [AdminResumeController::class, 'downloadTxt'])->name('resumes.export-txt');

    // Blog Posts
    Route::get('/blog', [AdminBlogController::class, 'index'])->name('blog.index');
    Route::get('/blog/create', [AdminBlogController::class, 'create'])->name('blog.create');
    Route::post('/blog', [AdminBlogController::class, 'store'])->name('blog.store');
    Route::get('/blog/{post}/edit', [AdminBlogController::class, 'edit'])->name('blog.edit');
    Route::put('/blog/{post}', [AdminBlogController::class, 'update'])->name('blog.update');
    Route::patch('/blog/{post}/toggle-status', [AdminBlogController::class, 'toggleStatus'])->name('blog.toggle-status');
    Route::delete('/blog/{post}', [AdminBlogController::class, 'destroy'])->name('blog.destroy');

    // Contact Inquiries
    Route::get('/contacts', [AdminContactController::class, 'index'])->name('contacts.index');
    Route::get('/contacts/{contact}', [AdminContactController::class, 'show'])->name('contacts.show');
    Route::delete('/contacts/{contact}', [AdminContactController::class, 'destroy'])->name('contacts.destroy');

    // Reviews Moderation
    Route::get('/reviews', [AdminReviewController::class, 'index'])->name('reviews.index');
    Route::patch('/reviews/{review}/toggle-public', [AdminReviewController::class, 'togglePublic'])->name('reviews.toggle-public');
    Route::delete('/reviews/{review}', [AdminReviewController::class, 'destroy'])->name('reviews.destroy');

    // Newsletter Subscribers
    Route::get('/subscribers', [AdminSubscriberController::class, 'index'])->name('subscribers.index');
    Route::get('/subscribers/export', [AdminSubscriberController::class, 'export'])->name('subscribers.export');
    Route::patch('/subscribers/{subscriber}/toggle-active', [AdminSubscriberController::class, 'toggleActive'])->name('subscribers.toggle-active');
    Route::delete('/subscribers/{subscriber}', [AdminSubscriberController::class, 'destroy'])->name('subscribers.destroy');

    // Legacy Database Import (Admin Only)
    Route::get('/import', [AdminImportController::class, 'index'])->name('import.index');
    Route::post('/import/analyze', [AdminImportController::class, 'analyze'])->name('import.analyze');
    Route::post('/import', [AdminImportController::class, 'import'])->name('import.process');
});
