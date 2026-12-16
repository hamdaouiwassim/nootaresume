<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class AdminBlogController extends Controller
{
    public function index(Request $request)
    {
        $query = BlogPost::with('author');

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('title', 'like', "%{$s}%")
                  ->orWhere('excerpt', 'like', "%{$s}%")
                  ->orWhere('category', 'like', "%{$s}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        $posts = $query->latest()->paginate(12)->withQueryString();
        $categories = BlogPost::whereNotNull('category')->distinct()->pluck('category');

        return view('admin.blog.index', compact('posts', 'categories'));
    }

    public function create()
    {
        return view('admin.blog.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:blog_posts,slug',
            'category' => 'nullable|string|max:100',
            'excerpt' => 'nullable|string|max:500',
            'content' => 'required|string',
            'reading_time' => 'nullable|string|max:50',
            'featured_image' => 'nullable|string|max:500',
            'featured_image_file' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif|max:5120',
            'status' => 'required|in:draft,published',
            'published_at' => 'nullable|date',
        ]);

        if ($request->hasFile('featured_image_file')) {
            $path = $request->file('featured_image_file')->store('blog', 'public');
            $validated['featured_image'] = 'storage/' . $path;
        }

        if (empty($validated['slug'])) {
            $validated['slug'] = Str::slug($validated['title']);
            $count = BlogPost::where('slug', 'like', "{$validated['slug']}%")->count();
            if ($count > 0) {
                $validated['slug'] .= '-' . ($count + 1);
            }
        }

        if (empty($validated['reading_time']) && !empty($validated['content'])) {
            $words = str_word_count(strip_tags($validated['content']));
            $minutes = max(1, ceil($words / 200));
            $validated['reading_time'] = "{$minutes} min read";
        }

        if ($validated['status'] === 'published' && empty($validated['published_at'])) {
            $validated['published_at'] = now();
        }

        $validated['user_id'] = Auth::id();
        unset($validated['featured_image_file']);

        $post = BlogPost::create($validated);

        return redirect()->route('admin.blog.index')->with('success', "Blog post '{$post->title}' created successfully.");
    }

    public function edit(BlogPost $post)
    {
        return view('admin.blog.edit', compact('post'));
    }

    public function update(Request $request, BlogPost $post)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:blog_posts,slug,' . $post->id,
            'category' => 'nullable|string|max:100',
            'excerpt' => 'nullable|string|max:500',
            'content' => 'required|string',
            'reading_time' => 'nullable|string|max:50',
            'featured_image' => 'nullable|string|max:500',
            'featured_image_file' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif|max:5120',
            'remove_featured_image' => 'nullable|boolean',
            'status' => 'required|in:draft,published',
            'published_at' => 'nullable|date',
        ]);

        if ($request->boolean('remove_featured_image')) {
            $validated['featured_image'] = null;
        } elseif ($request->hasFile('featured_image_file')) {
            $path = $request->file('featured_image_file')->store('blog', 'public');
            $validated['featured_image'] = 'storage/' . $path;
        }

        if ($validated['status'] === 'published' && empty($post->published_at) && empty($validated['published_at'])) {
            $validated['published_at'] = now();
        }

        unset($validated['featured_image_file'], $validated['remove_featured_image']);

        $post->update($validated);

        return redirect()->route('admin.blog.index')->with('success', "Blog post '{$post->title}' updated successfully.");
    }

    public function toggleStatus(BlogPost $post)
    {
        $newStatus = $post->status === 'published' ? 'draft' : 'published';
        $updates = ['status' => $newStatus];
        if ($newStatus === 'published' && !$post->published_at) {
            $updates['published_at'] = now();
        }
        $post->update($updates);

        $label = $newStatus === 'published' ? 'published' : 'moved to drafts';
        return back()->with('success', "Post '{$post->title}' {$label}.");
    }

    public function destroy(BlogPost $post)
    {
        $title = $post->title;
        $post->delete();

        return redirect()->route('admin.blog.index')->with('success', "Post '{$title}' deleted successfully.");
    }
}
