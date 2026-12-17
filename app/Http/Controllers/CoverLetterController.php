<?php

namespace App\Http\Controllers;

use App\Models\CoverLetter;
use App\Models\Resume;
use App\Services\DocumentPdfService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class CoverLetterController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $coverLetters = $user->coverLetters()->latest()->get();
        $resumes = $user->resumes()->latest()->get(['id', 'title']);

        return view('pages.cover-letters.index', compact('coverLetters', 'resumes'));
    }

    public function create(Request $request)
    {
        $user = Auth::user();
        $template = $request->query('template', 'classic');
        $color = $request->query('color', '#18181b');
        $title = $request->query('title', 'Cover Letter');
        $resumeId = $request->query('resume_id');

        $sourceResume = null;
        if ($resumeId) {
            $sourceResume = Resume::where('id', $resumeId)
                ->where('user_id', $user->id)
                ->first();
        }

        $personal = is_array($sourceResume?->data['personal'] ?? null)
            ? $sourceResume->data['personal']
            : [];

        $fullName = $personal['fullName'] ?? $user->name ?? 'Your Name';
        $jobTitle = $personal['jobTitle'] ?? '';

        $data = [
            'sender' => [
                'fullName' => $fullName,
                'jobTitle' => $jobTitle,
                'email' => $personal['email'] ?? $user->email ?? '',
                'phone' => $personal['phone'] ?? '',
                'location' => $personal['location'] ?? '',
                'website' => $personal['website'] ?? '',
            ],
            'recipient' => [
                'name' => 'Hiring Manager',
                'title' => '',
                'company' => '',
                'address' => '',
            ],
            'letter' => [
                'date' => now()->format('Y-m-d'),
                'subject' => $jobTitle ? "Application for {$jobTitle}" : 'Application for Position',
                'salutation' => 'Dear Hiring Manager,',
                'opening' => $sourceResume?->data['summary'] ?? 'I am writing to express my strong interest in joining your team. With a proven track record of delivering measurable impact and collaborating across functions, I am eager to contribute immediately.',
                'body' => "Throughout my career, I have focused on solving high-leverage problems with clarity, ownership, and attention to detail. I thrive in fast-moving environments where strong execution and clear communication matter.\n\nI would welcome the chance to discuss how my background and skills align with your current priorities.",
                'closing' => 'Thank you for your time and consideration. I look forward to speaking with you soon.',
                'signOff' => 'Sincerely,',
                'signatureName' => $fullName,
            ],
        ];

        $coverLetter = CoverLetter::create([
            'user_id' => $user->id,
            'resume_id' => $sourceResume?->id,
            'title' => $sourceResume ? ($sourceResume->title.' — Cover Letter') : $title,
            'template' => $template,
            'color' => $color,
            'data' => $data,
        ]);

        return redirect()->route('cover-letters.edit', $coverLetter);
    }

    public function guest(Request $request)
    {
        if (Auth::check()) {
            return redirect()->route('cover-letters.index');
        }

        $coverLetter = null;
        $initialTemplate = $request->query('template', 'classic');
        $initialColor = $request->query('color', '#18181b');

        return view('pages.cover-letters.editor', compact('coverLetter', 'initialTemplate', 'initialColor'));
    }

    public function edit(CoverLetter $coverLetter)
    {
        $this->authorizeOwner($coverLetter);

        return view('pages.cover-letters.editor', [
            'coverLetter' => $coverLetter,
            'initialTemplate' => $coverLetter->template,
            'initialColor' => $coverLetter->color,
        ]);
    }

    public function update(Request $request, CoverLetter $coverLetter)
    {
        $this->authorizeOwner($coverLetter);

        $validated = $request->validate([
            'title' => 'sometimes|string|max:255',
            'template' => 'sometimes|string|max:64',
            'color' => 'sometimes|string|max:32',
            'data' => 'sometimes|array',
        ]);

        $coverLetter->update($validated);

        return response()->json([
            'success' => true,
            'cover_letter' => $coverLetter,
        ]);
    }

    public function duplicate(CoverLetter $coverLetter)
    {
        $this->authorizeOwner($coverLetter);

        $copy = $coverLetter->replicate();
        $copy->title = $coverLetter->title.' (Copy)';
        $copy->save();

        return redirect()->route('cover-letters.index')
            ->with('success', 'Cover letter duplicated.');
    }

    public function destroy(CoverLetter $coverLetter)
    {
        $this->authorizeOwner($coverLetter);
        $coverLetter->delete();

        return redirect()->route('cover-letters.index')
            ->with('success', 'Cover letter deleted.');
    }

    public function exportPdf(CoverLetter $coverLetter, DocumentPdfService $pdfService)
    {
        $this->authorizeOwner($coverLetter);

        $filename = (Str::slug($coverLetter->title ?: 'cover-letter') ?: 'cover-letter').'.pdf';
        $pdfBinary = $pdfService->generateCoverLetter($coverLetter);

        return response($pdfBinary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function exportGuestPdf(Request $request, DocumentPdfService $pdfService)
    {
        if (! $request->user()) {
            return response()->json([
                'error' => 'unauthenticated',
                'message' => 'Please sign in to export your cover letter.',
            ], 401);
        }

        $validated = $request->validate([
            'title' => 'nullable|string|max:255',
            'template' => 'nullable|string|max:64',
            'color' => 'nullable|string|max:32',
            'data' => 'nullable|array',
        ]);

        $filename = (Str::slug($validated['title'] ?? 'cover-letter') ?: 'cover-letter').'.pdf';
        $pdfBinary = $pdfService->generateCoverLetterFromPayload($validated);

        return response($pdfBinary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    protected function authorizeOwner(CoverLetter $coverLetter): void
    {
        $user = Auth::user();
        if (! $user || ($coverLetter->user_id !== $user->id && ! $user->isAdmin())) {
            abort(403);
        }
    }
}
