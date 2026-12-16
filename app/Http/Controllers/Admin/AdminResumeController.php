<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Resume;
use App\Models\Template;
use App\Services\ResumeExportImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminResumeController extends Controller
{
    /**
     * Display a listing of all generated CVs across the platform.
     */
    public function index(Request $request)
    {
        $query = Resume::with(['user', 'templateModel', 'basicInfo'])
            ->withCount(['experiences', 'education', 'skills', 'projects', 'certificates', 'languages']);

        // Search filter
        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('title', 'like', "%{$s}%")
                  ->orWhere('name', 'like', "%{$s}%")
                  ->orWhereHas('user', function ($uq) use ($s) {
                      $uq->where('name', 'like', "%{$s}%")
                         ->orWhere('email', 'like', "%{$s}%");
                  })
                  ->orWhereHas('basicInfo', function ($bq) use ($s) {
                      $bq->where('full_name', 'like', "%{$s}%")
                         ->orWhere('email', 'like', "%{$s}%")
                         ->orWhere('job_title', 'like', "%{$s}%");
                  });
            });
        }

        // Template filter
        if ($request->filled('template') && $request->template !== 'all') {
            $query->where('template', $request->template);
        }

        // Plan filter (Pro vs Standard)
        if ($request->filled('plan')) {
            if ($request->plan === 'pro') {
                $query->whereHas('user', fn ($uq) => $uq->where('is_pro', true));
            } elseif ($request->plan === 'standard') {
                $query->where(function ($q) {
                    $q->whereDoesntHave('user')
                      ->orWhereHas('user', fn ($uq) => $uq->where('is_pro', false));
                });
            }
        }

        // Date filter
        if ($request->filled('date')) {
            if ($request->date === 'today') {
                $query->whereDate('created_at', today());
            } elseif ($request->date === 'this_week') {
                $query->where('created_at', '>=', now()->startOfWeek());
            } elseif ($request->date === 'this_month') {
                $query->where('created_at', '>=', now()->startOfMonth());
            }
        }

        // Sorting
        $sort = $request->query('sort', 'latest');
        if ($sort === 'oldest') {
            $query->oldest();
        } elseif ($sort === 'title') {
            $query->orderBy('title', 'asc');
        } else {
            $query->latest();
        }

        $resumes = $query->paginate(15)->withQueryString();

        // Platform-wide CV Statistics
        $totalResumes = Resume::count();
        $proResumes = Resume::whereHas('user', fn ($q) => $q->where('is_pro', true))->count();
        $standardResumes = $totalResumes - $proResumes;
        $classicResumes = Resume::where('template', 'classic')->count();
        $proTemplatesResumes = Resume::where('template', '!=', 'classic')->count();

        $availableTemplates = Template::pluck('name', 'slug')->toArray();

        return view('admin.resumes.index', compact(
            'resumes',
            'totalResumes',
            'proResumes',
            'standardResumes',
            'classicResumes',
            'proTemplatesResumes',
            'availableTemplates'
        ));
    }

    /**
     * Display or return JSON details for a specific generated CV.
     */
    public function show(Resume $resume)
    {
        $resume->load([
            'user',
            'templateModel',
            'basicInfo',
            'experiences',
            'education',
            'skills',
            'projects',
            'certificates',
            'languages',
            'hobbies',
        ]);

        if (request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'resume' => $resume,
            ]);
        }

        return view('admin.resumes.show', compact('resume'));
    }

    /**
     * Download the plain text ATS format for a CV directly from administration.
     */
    public function downloadTxt(Resume $resume, ResumeExportImportService $exporter)
    {
        $content = $exporter->exportTxt($resume);
        $filename = Str::slug($resume->title ?: 'resume') . '-ats.txt';

        return response()->streamDownload(function () use ($content) {
            echo $content;
        }, $filename, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    /**
     * Download the JSON backup format for a CV directly from administration.
     */
    public function downloadJson(Resume $resume, ResumeExportImportService $exporter)
    {
        $payload = $exporter->exportJson($resume);
        $filename = Str::slug($resume->title ?: 'resume') . '.json';

        return response()->streamDownload(function () use ($payload) {
            echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }, $filename, [
            'Content-Type' => 'application/json',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    /**
     * Remove the specified CV from storage.
     */
    public function destroy(Resume $resume)
    {
        $title = $resume->title ?: 'Untitled Resume';
        $resume->delete();

        return redirect()->route('admin.resumes.index')
            ->with('success', "Resume \"{$title}\" was successfully deleted.");
    }
}
