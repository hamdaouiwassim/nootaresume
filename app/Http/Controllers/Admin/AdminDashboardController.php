<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\Resume;
use App\Models\Review;
use App\Models\Subscriber;
use App\Models\Template;
use App\Models\User;
use Illuminate\Http\Request;

class AdminDashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'total_users' => User::count(),
            'pro_users' => User::where('is_pro', true)->count(),
            'total_resumes' => Resume::count(),
            'total_templates' => Template::count(),
            'total_reviews' => Review::count(),
            'approved_reviews' => Review::where('is_public', true)->count(),
            'total_subscribers' => Subscriber::count(),
            'active_subscribers' => Subscriber::where('is_active', true)->count(),
            'total_posts' => BlogPost::count(),
            'published_posts' => BlogPost::where('status', 'published')->count(),
            'total_contacts' => \App\Models\ContactMessage::count(),
        ];

        $latestUsers = User::latest()->take(5)->get();
        $latestResumes = Resume::with(['user', 'templateModel'])->latest()->take(5)->get();
        $latestInquiries = \App\Models\ContactMessage::latest()->take(4)->get();
        $latestReviews = Review::with('user')->latest()->take(4)->get();

        return view('admin.dashboard', compact('stats', 'latestUsers', 'latestResumes', 'latestInquiries', 'latestReviews'));
    }
}
