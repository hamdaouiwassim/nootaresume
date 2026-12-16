<?php

namespace App\Http\Controllers;

use App\Models\WorkCertificate;
use App\Services\DocumentPdfService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class WorkCertificateController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $certificates = $user->workCertificates()->latest()->get();

        return view('pages.work-certificates.index', compact('certificates'));
    }

    public function create(Request $request)
    {
        $user = Auth::user();
        $template = $request->query('template', 'official');
        $color = $request->query('color', '#18181b');
        $title = $request->query('title', 'Employment Certificate');
        $today = now()->format('Y-m-d');

        $data = [
            'company' => [
                'name' => 'Your Company Name',
                'tagline' => 'Technology & Services',
                'address' => '',
                'email' => '',
                'phone' => '',
                'website' => '',
                'logo' => '',
            ],
            'certificate' => [
                'documentTitle' => 'Certificate of Employment',
                'referenceNumber' => 'CERT-' . now()->format('Y') . '-' . str_pad((string) random_int(100, 9999), 4, '0', STR_PAD_LEFT),
                'issueDate' => $today,
                'issueLocation' => '',
                'introStatement' => 'To Whom It May Concern,',
            ],
            'employee' => [
                'fullName' => $user->name ?? 'Employee Name',
                'employeeId' => '',
                'jobTitle' => 'Software Engineer',
                'department' => 'Engineering',
                'employmentType' => 'Full-Time',
                'startDate' => now()->subYears(2)->format('Y-m-d'),
                'endDate' => $today,
                'isCurrent' => false,
                'responsibilities' => 'Designed, developed, and maintained scalable web applications, collaborated with cross-functional product teams, and mentored junior team members.',
                'commendation' => 'During their tenure with us, they consistently demonstrated professionalism, dedication, and strong technical expertise.',
                'closingNote' => 'This certificate is issued upon request for official verification purposes without any liability on the part of the company.',
            ],
            'signatory' => [
                'name' => 'HR Manager',
                'title' => 'Head of Human Resources',
                'stampLabel' => 'OFFICIAL HR VERIFIED',
            ],
        ];

        $certificate = WorkCertificate::create([
            'user_id' => $user->id,
            'title' => $title,
            'template' => $template,
            'color' => $color,
            'data' => $data,
        ]);

        return redirect()->route('work-certificates.edit', $certificate);
    }

    public function guest(Request $request)
    {
        if (Auth::check()) {
            return redirect()->route('work-certificates.index');
        }

        $certificate = null;
        $initialTemplate = $request->query('template', 'official');
        $initialColor = $request->query('color', '#18181b');

        return view('pages.work-certificates.editor', compact('certificate', 'initialTemplate', 'initialColor'));
    }

    public function edit(WorkCertificate $workCertificate)
    {
        $this->authorizeOwner($workCertificate);

        return view('pages.work-certificates.editor', [
            'certificate' => $workCertificate,
            'initialTemplate' => $workCertificate->template,
            'initialColor' => $workCertificate->color,
        ]);
    }

    public function update(Request $request, WorkCertificate $workCertificate)
    {
        $this->authorizeOwner($workCertificate);

        $validated = $request->validate([
            'title' => 'sometimes|string|max:255',
            'template' => 'sometimes|string|max:64',
            'color' => 'sometimes|string|max:32',
            'data' => 'sometimes|array',
        ]);

        $workCertificate->update($validated);

        return response()->json([
            'success' => true,
            'work_certificate' => $workCertificate,
        ]);
    }

    public function duplicate(WorkCertificate $workCertificate)
    {
        $this->authorizeOwner($workCertificate);

        $copy = $workCertificate->replicate();
        $copy->title = $workCertificate->title . ' (Copy)';
        $copy->save();

        return redirect()->route('work-certificates.index')
            ->with('success', 'Work certificate duplicated.');
    }

    public function destroy(WorkCertificate $workCertificate)
    {
        $this->authorizeOwner($workCertificate);
        $workCertificate->delete();

        return redirect()->route('work-certificates.index')
            ->with('success', 'Work certificate deleted.');
    }

    public function exportPdf(WorkCertificate $workCertificate, DocumentPdfService $pdfService)
    {
        $this->authorizeOwner($workCertificate);

        $filename = (Str::slug($workCertificate->title ?: 'work-certificate') ?: 'work-certificate') . '.pdf';
        $pdfBinary = $pdfService->generateWorkCertificate($workCertificate);

        return response($pdfBinary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function exportGuestPdf(Request $request, DocumentPdfService $pdfService)
    {
        $validated = $request->validate([
            'title' => 'nullable|string|max:255',
            'template' => 'nullable|string|max:64',
            'color' => 'nullable|string|max:32',
            'data' => 'nullable|array',
        ]);

        $filename = (Str::slug($validated['title'] ?? 'work-certificate') ?: 'work-certificate') . '.pdf';
        $pdfBinary = $pdfService->generateWorkCertificateFromPayload($validated);

        return response($pdfBinary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    protected function authorizeOwner(WorkCertificate $workCertificate): void
    {
        $user = Auth::user();
        if (!$user || ($workCertificate->user_id !== $user->id && !$user->isAdmin())) {
            abort(403);
        }
    }
}

