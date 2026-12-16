<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\Request;

class AdminReviewController extends Controller
{
    public function index(Request $request)
    {
        $query = Review::with('user');

        if ($request->filled('rating')) {
            $query->where('rating', $request->rating);
        }

        if ($request->filled('status')) {
            if ($request->status === 'public') {
                $query->where('is_public', true);
            } elseif ($request->status === 'hidden') {
                $query->where('is_public', false);
            }
        }

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('comment', 'like', "%{$s}%")
                  ->orWhere('title', 'like', "%{$s}%")
                  ->orWhereHas('user', function ($uq) use ($s) {
                      $uq->where('name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%");
                  });
            });
        }

        $reviews = $query->latest()->paginate(15)->withQueryString();

        return view('admin.reviews.index', compact('reviews'));
    }

    public function togglePublic(Review $review)
    {
        $review->update([
            'is_public' => !$review->is_public,
        ]);

        $status = $review->is_public ? 'approved for public display on homepage' : 'hidden from public display';
        return back()->with('success', "Review from {$review->user?->name} {$status}.");
    }

    public function destroy(Review $review)
    {
        $author = $review->user?->name ?? 'User';
        $review->delete();

        return redirect()->route('admin.reviews.index')->with('success', "Review from {$author} deleted successfully.");
    }
}
