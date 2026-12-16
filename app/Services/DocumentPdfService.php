<?php

namespace App\Services;

use App\Models\CoverLetter;
use App\Models\WorkCertificate;
use Illuminate\Support\Facades\File;

class DocumentPdfService
{
    public function __construct(
        protected ResumePdfService $resumePdfService
    ) {}

    public function generateCoverLetter(CoverLetter $coverLetter): string
    {
        return $this->resumePdfService->renderHtmlToPdf(
            $this->buildCoverLetterHtml([
                'title' => $coverLetter->title ?: 'Cover Letter',
                'template' => $coverLetter->template ?: 'classic',
                'color' => $coverLetter->color ?: '#18181b',
                'data' => is_array($coverLetter->data) ? $coverLetter->data : [],
            ])
        );
    }

    public function generateCoverLetterFromPayload(array $payload): string
    {
        return $this->resumePdfService->renderHtmlToPdf(
            $this->buildCoverLetterHtml($payload)
        );
    }

    public function buildCoverLetterHtml(array $payload): string
    {
        return $this->buildDocumentHtml('cover-letter', [
            'title' => $payload['title'] ?? 'Cover Letter',
            'template' => $payload['template'] ?? 'classic',
            'color' => $payload['color'] ?? '#18181b',
            'data' => is_array($payload['data'] ?? null) ? $payload['data'] : [],
        ]);
    }

    public function generateWorkCertificate(WorkCertificate $certificate): string
    {
        return $this->resumePdfService->renderHtmlToPdf(
            $this->buildWorkCertificateHtml([
                'title' => $certificate->title ?: 'Work Certificate',
                'template' => $certificate->template ?: 'official',
                'color' => $certificate->color ?: '#18181b',
                'data' => is_array($certificate->data) ? $certificate->data : [],
            ])
        );
    }

    public function generateWorkCertificateFromPayload(array $payload): string
    {
        return $this->resumePdfService->renderHtmlToPdf(
            $this->buildWorkCertificateHtml($payload)
        );
    }

    public function buildWorkCertificateHtml(array $payload): string
    {
        return $this->buildDocumentHtml('work-certificate', [
            'title' => $payload['title'] ?? 'Work Certificate',
            'template' => $payload['template'] ?? 'official',
            'color' => $payload['color'] ?? '#18181b',
            'data' => is_array($payload['data'] ?? null) ? $payload['data'] : [],
        ]);
    }

    protected function buildDocumentHtml(string $kind, array $payload): string
    {
        $documentsJs = File::exists(public_path('js/documents.js'))
            ? File::get(public_path('js/documents.js'))
            : '';

        return view('documents.pdf', [
            'kind' => $kind,
            'title' => $payload['title'] ?? 'Document',
            'docPayload' => $payload,
            'documentsJs' => $documentsJs,
        ])->render();
    }
}

