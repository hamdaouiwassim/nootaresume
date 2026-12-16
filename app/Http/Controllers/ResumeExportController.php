<?php

namespace App\Http\Controllers;

use App\Models\Resume;
use App\Services\ResumePdfService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ResumeExportController extends Controller
{
    /**
     * Authorize template entitlement and export a vector PDF via Headless Chrome (Browsershot).
     */
    public function export(Request $request, Resume $resume, ResumePdfService $pdfService)
    {
        $user = $request->user();

        // 0. Ensure user owns resume or is administrator
        if ($resume->user_id && $resume->user_id !== $user->id && ! $user->isAdmin()) {
            abort(403);
        }

        $templateSlug = $resume->template_slug;

        // 1. Authorize Template Access
        if (! $user->canDownloadTemplate($templateSlug)) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'error' => 'paywall_required',
                    'message' => 'Please unlock this template or activate your pass to export.',
                    'open_paywall' => true,
                    'template' => $templateSlug,
                ], 403);
            }

            return redirect()->back()
                ->with('open_paywall', true)
                ->with('error', 'Please unlock this template or activate your pass to export.');
        }

        $filename = (Str::slug($resume->title ?: 'resume') ?: 'resume').'-ATS.pdf';

        // Preflight JSON entitlement check (used by frontend/API callers expecting JSON)
        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'authorized' => true,
                'template' => $templateSlug,
                'filename' => $filename,
            ]);
        }

        $pageBreaks = $this->parsePageBreaks($request->query('pageBreaks'));
        $pdfBinary = $pdfService->generate($resume, $pageBreaks);

        // 2. Consume Free Allowance only after PDF renders successfully
        if (! $user->has_lifetime_access && ! $user->hasActiveSprint() && ! $user->hasActiveProPeriod() && ! $user->isAdmin()) {
            if (in_array($templateSlug, ['classic-minimal', 'classic'], true) && (int) $user->free_downloads_used < 1) {
                $user->increment('free_downloads_used');
            }
        }

        return response($pdfBinary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    /**
     * Export a guest editor resume payload as a vector PDF via Headless Chrome (Browsershot).
     */
    public function exportGuest(Request $request, ResumePdfService $pdfService)
    {
        $validated = $request->validate([
            'title' => 'nullable|string|max:255',
            'template' => 'nullable|string|max:64',
            'color' => 'nullable|string|max:32',
            'section_order' => 'nullable|array',
            'pageBreaks' => 'nullable|array',
            'data' => 'nullable|array',
        ]);

        $templateSlug = trim((string) ($validated['template'] ?? 'classic')) ?: 'classic';
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'error' => 'unauthenticated',
                'message' => 'Please sign in to export your resume.',
            ], 401);
        }

        if (! $user->canDownloadTemplate($templateSlug)) {
            return response()->json([
                'error' => 'paywall_required',
                'message' => 'Please unlock this template or activate your pass to export.',
                'open_paywall' => true,
                'template' => $templateSlug,
            ], 403);
        }

        $filename = (Str::slug($validated['title'] ?? 'resume') ?: 'resume').'-ATS.pdf';
        $pdfBinary = $pdfService->generateFromPayload($validated);

        if (! $user->has_lifetime_access && ! $user->hasActiveSprint() && ! $user->hasActiveProPeriod() && ! $user->isAdmin()) {
            if (in_array($templateSlug, ['classic-minimal', 'classic'], true) && (int) $user->free_downloads_used < 1) {
                $user->increment('free_downloads_used');
            }
        }

        return response($pdfBinary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    protected function parsePageBreaks(mixed $raw): array
    {
        if (is_array($raw)) {
            return array_values(array_filter(array_map('strval', $raw)));
        }

        if (is_string($raw) && $raw !== '') {
            return array_values(array_filter(array_map('trim', explode(',', $raw))));
        }

        return [];
    }
}
