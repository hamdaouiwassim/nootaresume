<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'is_admin',
        'is_pro',
        'dodo_customer_id',
        'dodo_subscription_id',
        'dodo_payment_id',
        'paddle_customer_id',
        'paddle_subscription_id',
        'paddle_transaction_id',
        'sprint_expires_at',
        'has_lifetime_access',
        'ai_credits',
        'unlocked_template_slugs',
        'free_downloads_used',
        'stripe_customer_id',
        'stripe_subscription_id',
        'subscription_plan',
        'pro_expires_at',
        'oauth_provider',
        'google_id',
        'google_avatar',
        'google_token',
        'google_refresh_token',
        'linkedin_id',
        'linkedin_avatar',
        'linkedin_token',
        'linkedin_refresh_token',
        'github_import_token',
        'github_import_login',
        'github_import_connected_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'google_token',
        'google_refresh_token',
        'linkedin_token',
        'linkedin_refresh_token',
        'github_import_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'is_pro' => 'boolean',
            'sprint_expires_at' => 'datetime',
            'has_lifetime_access' => 'boolean',
            'ai_credits' => 'integer',
            'unlocked_template_slugs' => 'array',
            'free_downloads_used' => 'integer',
            'pro_expires_at' => 'datetime',
            'github_import_connected_at' => 'datetime',
        ];
    }

    public function resumes()
    {
        return $this->hasMany(Resume::class);
    }

    public function coverLetters()
    {
        return $this->hasMany(CoverLetter::class);
    }

    public function adminProfile()
    {
        return $this->hasOne(Admin::class);
    }

    public function candidate()
    {
        return $this->hasOne(Candidate::class);
    }

    public function review()
    {
        return $this->hasOne(Review::class);
    }

    public function blogPosts()
    {
        return $this->hasMany(BlogPost::class);
    }

    public function isAdmin(): bool
    {
        return (bool) $this->is_admin;
    }

    public function isPro(): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        if ($this->has_lifetime_access || $this->hasActiveSprint() || $this->hasActiveProPeriod()) {
            return true;
        }

        if ($this->is_pro && ! $this->pro_expires_at) {
            return true;
        }

        return false;
    }

    /**
     * Check if user has an active 14-day sprint.
     */
    public function hasActiveSprint(): bool
    {
        return $this->sprint_expires_at && now()->lt($this->sprint_expires_at);
    }

    /**
     * Check if user has an active timed Pro pass (e.g. Annual or Monthly).
     */
    public function hasActiveProPeriod(): bool
    {
        return $this->pro_expires_at && now()->lt($this->pro_expires_at);
    }

    /**
     * Check if user has full ATS scanner and AI optimization access.
     */
    public function hasAtsAccess(): bool
    {
        return $this->isAdmin() || $this->has_lifetime_access || $this->hasActiveSprint() || $this->hasActiveProPeriod();
    }

    /**
     * Check if user has AI credits available.
     */
    public function hasAiCredits(): bool
    {
        return (int) $this->ai_credits > 0;
    }

    /**
     * Check if the user can select and save the given template in the editor.
     */
    public function canUseTemplate(string $templateSlug): bool
    {
        if (in_array($templateSlug, ['classic-minimal', 'classic'], true) || $this->isPro() || $this->isAdmin()) {
            return true;
        }

        return in_array($templateSlug, $this->unlocked_template_slugs ?? [], true);
    }

    /**
     * Verify if the user is authorized to export the given template.
     */
    public function canDownloadTemplate(string $templateSlug): bool
    {
        // 0. Admins have access to everything
        if ($this->isAdmin()) {
            return true;
        }

        // 1. Lifetime license grants all templates
        if ($this->has_lifetime_access) {
            return true;
        }

        // 2. Active 14-day sprint or timed Pro pass (e.g. Annual) grants all templates
        if ($this->hasActiveSprint() || $this->hasActiveProPeriod()) {
            return true;
        }

        // 3. User specifically unlocked this single template
        $unlocked = $this->unlocked_template_slugs ?? [];
        if (in_array($templateSlug, $unlocked, true)) {
            return true;
        }

        // 4. Free template allowance (1 free export)
        if (in_array($templateSlug, ['classic-minimal', 'classic'], true) && $this->free_downloads_used < 1) {
            return true;
        }

        return false;
    }

    public function hasDodoSubscription(): bool
    {
        return ! empty($this->dodo_subscription_id);
    }
}
