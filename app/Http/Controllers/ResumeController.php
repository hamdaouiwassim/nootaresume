<?php

namespace App\Http\Controllers;

use App\Models\Resume;
use App\Services\ResumeExportImportService;
use App\Services\ResumeSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ResumeController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $resumes = $user ? $user->resumes()->latest()->get() : collect();
        return view('pages.resumes', compact('resumes'));
    }

    public function create(Request $request)
    {
        $template = $request->query('template', 'classic');
        if ($template !== 'classic' && Auth::check() && !Auth::user()->isPro() && !Auth::user()->isAdmin()) {
            $template = 'classic';
        }
        $color = $request->query('color', '#3b82f6');
        $title = $request->query('title', 'Untitled Resume');

        $defaultData = [
            'personal' => [
                'fullName' => Auth::user()?->name ?? 'Your Name',
                'jobTitle' => '',
                'email' => Auth::user()?->email ?? '',
                'phone' => '',
                'location' => '',
                'website' => '',
            ],
            'summary' => '',
            'experience' => [],
            'education' => [],
            'skills' => [],
            'languages' => [],
            'hobbies' => [],
            'socials' => [],
            'projects' => [],
            'certificates' => [],
        ];

        if (Auth::check()) {
            $resume = Resume::create([
                'user_id' => Auth::id(),
                'title' => $title,
                'name' => $title,
                'template' => $template,
                'color' => $color,
                'data' => $defaultData,
            ]);

            app(\App\Services\ResumeSyncService::class)->syncToRelational($resume);

            return redirect()->route('resumes.edit', $resume);
        }

        return redirect()->route('editor.guest', ['template' => $template, 'color' => $color]);
    }

    public function edit(Resume $resume)
    {
        if ($resume->user_id && $resume->user_id !== Auth::id()) {
            abort(403);
        }

        return view('pages.editor', compact('resume'));
    }

    public function guestEditor(Request $request)
    {
        $template = $request->query('template', 'classic');
        $color = $request->query('color', '#3b82f6');
        return view('pages.editor-guest', compact('template', 'color'));
    }

    public function saveGuestDraft(Request $request)
    {
        $validated = $request->validate([
            'title' => 'nullable|string|max:255',
            'template' => 'nullable|string|max:64',
            'color' => 'nullable|string|max:32',
            'section_order' => 'nullable|array',
            'data' => 'nullable|array',
        ]);

        session(['guest_resume' => $validated]);

        return response()->json([
            'success' => true,
            'message' => 'Guest draft saved into session.',
        ]);
    }

    public function update(Request $request, Resume $resume)
    {
        if ($resume->user_id && $resume->user_id !== Auth::id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'title' => 'sometimes|string|max:255',
            'name' => 'sometimes|string|max:255',
            'template' => 'sometimes|string|max:64',
            'color' => 'sometimes|string|max:32',
            'data' => 'sometimes|array',
            'photo_path' => 'nullable|string',
            'section_order' => 'sometimes|nullable|array',
            'typography' => 'sometimes|nullable|array',
            'public_profile_enabled' => 'sometimes|boolean',
            'public_profile_slug' => 'sometimes|nullable|string|max:80',
        ]);

        if (isset($validated['title']) && empty($validated['name'])) {
            $validated['name'] = $validated['title'];
        }

        // Classic is default; other templates are available only in PRO mode
        if (isset($validated['template']) && $validated['template'] !== 'classic') {
            $user = Auth::user();
            if ($user && !$user->isPro() && !$user->isAdmin()) {
                $validated['template'] = 'classic';
            }
        }

        $resume->update($validated);

        app(\App\Services\ResumeSyncService::class)->syncToRelational($resume);

        return response()->json([
            'success' => true,
            'message' => 'Resume saved successfully',
            'resume' => $resume,
        ]);
    }

    public function uploadPhoto(Request $request, Resume $resume)
    {
        if ($resume->user_id && $resume->user_id !== Auth::id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $request->validate([
            'photo' => 'required|image|max:4096',
        ]);

        $path = $request->file('photo')->store('photos', 'public');
        $url = Storage::url($path);

        $data = $resume->data ?? [];
        $data['personal']['photo'] = $url;

        $resume->update([
            'photo_path' => $url,
            'data' => $data,
        ]);

        return response()->json([
            'success' => true,
            'url' => $url,
        ]);
    }

    public function duplicate(Resume $resume)
    {
        if ($resume->user_id && $resume->user_id !== Auth::id()) {
            abort(403);
        }

        $clone = $resume->replicate();
        $clone->title = $resume->title . ' (Copy)';
        $clone->save();

        return redirect()->route('resumes.index')->with('success', 'Resume duplicated successfully.');
    }

    public function destroy(Resume $resume)
    {
        if ($resume->user_id && $resume->user_id !== Auth::id()) {
            if (request()->wantsJson()) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }
            abort(403);
        }

        $resume->delete();

        if (request()->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return redirect()->route('resumes.index')->with('success', 'Resume deleted successfully.');
    }

    public function exportJson(Resume $resume, ResumeExportImportService $exporter)
    {
        if ($resume->user_id && $resume->user_id !== Auth::id()) {
            abort(403);
        }

        $payload = $exporter->exportJson($resume);
        $filename = Str::slug($resume->title ?: 'resume') . '.json';

        return response()->streamDownload(function () use ($payload) {
            echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }, $filename, [
            'Content-Type' => 'application/json',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    public function exportTxt(Resume $resume, ResumeExportImportService $exporter)
    {
        if ($resume->user_id && $resume->user_id !== Auth::id()) {
            abort(403);
        }

        $content = $exporter->exportTxt($resume);
        $filename = Str::slug($resume->title ?: 'resume') . '-ats.txt';

        return response()->streamDownload(function () use ($content) {
            echo $content;
        }, $filename, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    public function import(Request $request, ResumeExportImportService $importer, ResumeSyncService $syncService)
    {
        $raw = null;

        if ($request->hasFile('resume_file')) {
            $file = $request->file('resume_file');
            $request->validate([
                'resume_file' => 'required|file|max:5120',
            ]);
            $contents = file_get_contents($file->getRealPath());
            $raw = json_decode($contents, true);
        } elseif ($request->isJson() || $request->has('resume_data')) {
            $raw = $request->input('resume_data') ?? $request->json()->all();
            if (is_string($raw)) {
                $raw = json_decode($raw, true);
            }
        }

        if (!is_array($raw)) {
            if ($request->wantsJson()) {
                return response()->json(['error' => 'Invalid JSON resume file format.'], 422);
            }
            return redirect()->back()->with('error', 'Could not read the uploaded JSON file. Please ensure it is a valid JSON document.');
        }

        $normalized = $importer->normalizeImportData($raw);

        if (Auth::check()) {
            $resume = Resume::create([
                'user_id' => Auth::id(),
                'title' => $normalized['title'] ?? 'Imported Resume',
                'name' => $normalized['title'] ?? 'Imported Resume',
                'template' => $normalized['template'] ?? 'classic',
                'color' => $normalized['color'] ?? '#3b82f6',
                'data' => $normalized['data'] ?? [],
            ]);

            $syncService->syncToRelational($resume);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Resume imported successfully',
                    'resume' => $resume,
                    'redirect' => route('resumes.edit', $resume),
                ]);
            }

            return redirect()->route('resumes.edit', $resume)->with('success', 'Resume imported successfully!');
        }

        // Guest handling
        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => $normalized,
            ]);
        }

        return redirect()->route('editor.guest', [
            'template' => $normalized['template'] ?? 'classic',
            'color' => $normalized['color'] ?? '#3b82f6',
        ])->with('imported_data', $normalized['data']);
    }
}
