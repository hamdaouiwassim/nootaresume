<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\Candidate;
use App\Models\Resume;
use App\Models\Review;
use App\Models\Subscriber;
use App\Models\Template;
use App\Models\User;
use App\Services\LegacyDatabaseImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;

class AdminImportController extends Controller
{
    public function __construct(
        protected LegacyDatabaseImportService $importService
    ) {}

    /**
     * Display the Database Import dashboard in the admin backoffice.
     */
    public function index()
    {
        $detectedFiles = $this->importService->getDetectedBackupFiles();

        $currentStats = [
            'users' => User::count(),
            'candidates' => Candidate::count(),
            'resumes' => Resume::count(),
            'blog_posts' => BlogPost::count(),
            'reviews' => Review::count(),
            'subscribers' => Subscriber::count(),
            'templates' => Template::count(),
        ];

        return view('admin.import.index', compact('detectedFiles', 'currentStats'));
    }

    /**
     * Dry-run analysis of the selected or uploaded SQL file.
     */
    public function analyze(Request $request): JsonResponse
    {
        $sqlContent = $this->extractSqlContent($request);

        if (!$sqlContent) {
            return response()->json([
                'success' => false,
                'message' => 'Please upload a valid .sql backup file or select a detected file on the server.',
            ], 422);
        }

        try {
            $analysis = $this->importService->analyze($sqlContent);

            return response()->json([
                'success' => true,
                'analysis' => $analysis,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Analysis failed: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Process the actual import.
     */
    public function import(Request $request)
    {
        $request->validate([
            'mode' => 'required|in:upsert,skip,clean',
            'tables' => 'nullable|array',
            'server_file' => 'nullable|string',
            'sql_file' => 'nullable|file|max:30720', // max 30MB
        ]);

        $sqlContent = $this->extractSqlContent($request);

        if (!$sqlContent) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No SQL backup file provided.',
                ], 422);
            }
            return redirect()->back()->with('error', 'Please provide or select a valid .sql dump file.');
        }

        $selectedTables = $request->input('tables', []);
        if (empty($selectedTables)) {
            // Default to all supported tables
            $selectedTables = [
                'users', 'candidates', 'templates', 'admins', 'resumes',
                'basic_infos', 'experiences', 'education', 'skills',
                'projects', 'certificates', 'languages', 'hobbies',
                'blog_posts', 'reviews', 'subscribers'
            ];
        }

        try {
            $result = $this->importService->import($sqlContent, [
                'mode' => $request->input('mode', 'upsert'),
                'selected_tables' => $selectedTables,
                'preserve_admin_id' => Auth::id(),
            ]);

            if ($request->wantsJson()) {
                return response()->json($result);
            }

            return redirect()->route('admin.import.index')
                ->with('success', 'Legacy database imported successfully! Obsolete tables and extra fields were eliminated.')
                ->with('import_stats', $result['stats']);
        } catch (\Throwable $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Import error: ' . $e->getMessage(),
                ], 500);
            }

            return redirect()->back()->with('error', 'Import failed: ' . $e->getMessage());
        }
    }

    /**
     * Extract SQL content from either an uploaded file or a selected detected server path.
     */
    protected function extractSqlContent(Request $request): ?string
    {
        // 1. Check for uploaded file
        if ($request->hasFile('sql_file')) {
            $file = $request->file('sql_file');
            if ($file->isValid()) {
                return File::get($file->getRealPath());
            }
        }

        // 2. Check for server file path
        if ($serverFile = $request->input('server_file')) {
            $realPath = realpath($serverFile);

            // Security check: ensure file exists and ends with .sql
            if ($realPath && File::isFile($realPath) && str_ends_with(strtolower($realPath), '.sql')) {
                // Ensure the path is within workspace or storage
                $allowedPrefixes = [
                    realpath(base_path('..')),
                    realpath(base_path()),
                    realpath(storage_path()),
                ];

                $isAllowed = false;
                foreach ($allowedPrefixes as $prefix) {
                    if ($prefix && str_starts_with($realPath, $prefix)) {
                        $isAllowed = true;
                        break;
                    }
                }

                if ($isAllowed) {
                    return File::get($realPath);
                }
            }
        }

        return null;
    }
}
