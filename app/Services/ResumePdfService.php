<?php

namespace App\Services;

use App\Models\Resume;
use Illuminate\Support\Facades\File;
use Spatie\Browsershot\Browsershot;

class ResumePdfService
{
    /**
     * Render a persisted Resume model into a vector A4 PDF binary via Headless Chrome.
     */
    public function generate(Resume $resume, array $pageBreaks = []): string
    {
        $data = is_array($resume->data) ? $resume->data : [];
        $breaks = ! empty($pageBreaks)
            ? $pageBreaks
            : (is_array($data['pageBreaks'] ?? null) ? $data['pageBreaks'] : []);

        $payload = [
            'id' => $resume->id,
            'title' => $resume->title ?: 'Resume',
            'template' => $this->resolveRenderTemplate($resume->template),
            'color' => $resume->color ?: '#1f2937',
            'section_order' => $resume->section_order ?? ['profile', 'experience', 'education', 'skills', 'projects', 'certificates', 'languages', 'hobbies'],
            'pageBreaks' => array_values($breaks),
            'data' => $data,
        ];

        return $this->generateFromPayload($payload);
    }

    /**
     * Render an arbitrary resume payload (used for guest editor exports or previews).
     */
    public function generateFromPayload(array $payload): string
    {
        return $this->renderHtmlToPdf($this->buildHtml($payload));
    }

    /**
     * Render any self-contained HTML string to an A4 vector PDF via Headless Chrome.
     */
    public function renderHtmlToPdf(string $html): string
    {
        $chromeDataDir = storage_path('app/browsershot-chrome');
        File::ensureDirectoryExists($chromeDataDir);
        File::ensureDirectoryExists($chromeDataDir.'/.config');
        File::ensureDirectoryExists($chromeDataDir.'/.cache');

        $browsershot = Browsershot::html($html)
            ->noSandbox()
            ->userDataDir($chromeDataDir)
            ->setNodeEnv([
                'HOME' => $chromeDataDir,
                'XDG_CONFIG_HOME' => $chromeDataDir.'/.config',
                'XDG_CACHE_HOME' => $chromeDataDir.'/.cache',
            ])
            ->addChromiumArguments([
                'disable-setuid-sandbox',
                'disable-dev-shm-usage',
                'disable-gpu',
                'no-zygote',
            ])
            ->format('A4')
            ->margins(0, 0, 0, 0)
            ->showBackground()
            ->emulateMedia('print')
            ->windowSize(794, 1123)
            ->waitForFunction('window.__PDF_READY__ === true')
            ->timeout((int) config('services.browsershot.timeout', 60));

        if ($nodeBinary = $this->resolveBinary(config('services.browsershot.node_binary'), [
            '/usr/local/bin/node',
            '/opt/homebrew/bin/node',
            '/usr/bin/node',
        ])) {
            $browsershot->setNodeBinary($nodeBinary);
        }

        if ($npmBinary = $this->resolveBinary(config('services.browsershot.npm_binary'), [
            '/usr/local/bin/npm',
            '/opt/homebrew/bin/npm',
            '/usr/bin/npm',
        ])) {
            $browsershot->setNpmBinary($npmBinary);
        }

        if ($chromePath = $this->resolveBinary(config('services.browsershot.chrome_path'), [
            '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
            '/usr/bin/google-chrome',
            '/usr/bin/google-chrome-stable',
            '/usr/bin/chromium',
            '/usr/bin/chromium-browser',
        ])) {
            $browsershot->setChromePath($chromePath);
        }

        return $browsershot->pdf();
    }

    /**
     * Build self-contained HTML for headless browser PDF rendering.
     */
    public function buildHtml(array $payload): string
    {
        $normalized = [
            'title' => $payload['title'] ?? 'Resume',
            'template' => $this->resolveRenderTemplate($payload['template'] ?? 'classic'),
            'color' => $payload['color'] ?? '#1f2937',
            'section_order' => $payload['section_order'] ?? ['profile', 'experience', 'education', 'skills', 'projects', 'certificates', 'languages', 'hobbies'],
            'pageBreaks' => array_values(is_array($payload['pageBreaks'] ?? null) ? $payload['pageBreaks'] : []),
            'data' => $this->inlineLocalPhoto(is_array($payload['data'] ?? null) ? $payload['data'] : []),
        ];

        return view('resumes.pdf', [
            'title' => $normalized['title'],
            'resumePayload' => $normalized,
            'styleCss' => $this->readPublicAsset('css/style.css'),
            'resumeCss' => $this->readPublicAsset('css/resume.css'),
            'storeJs' => $this->readPublicAsset('js/store.js'),
            'renderJs' => $this->readPublicAsset('js/render.js'),
        ])->render();
    }

    protected function resolveRenderTemplate(?string $template): string
    {
        $slug = trim((string) ($template ?: 'classic'));
        if ($slug === 'classic-minimal') {
            return 'classic';
        }

        return $slug;
    }

    protected function inlineLocalPhoto(array $data): array
    {
        $photo = $data['personal']['photo'] ?? null;
        if (! is_string($photo) || $photo === '') {
            return $data;
        }

        // Allow safe base64-encoded raster images directly
        if (preg_match('/^data:image\/(png|jpe?g|webp);base64,[A-Za-z0-9+\/=]+$/i', $photo)) {
            return $data;
        }

        // Reject external/internal URLs (SSRF prevention in Headless Chrome)
        if (preg_match('/^(https?:|file:|\/\/|data:)/i', trim($photo))) {
            $data['personal']['photo'] = '';

            return $data;
        }

        $relative = ltrim(parse_url($photo, PHP_URL_PATH) ?: $photo, '/');
        if (str_contains($relative, '..')) {
            $data['personal']['photo'] = '';

            return $data;
        }

        $candidates = [
            public_path($relative),
        ];

        if (str_starts_with($relative, 'storage/')) {
            $candidates[] = storage_path('app/public/'.substr($relative, strlen('storage/')));
        }

        foreach ($candidates as $filePath) {
            if ($filePath && is_file($filePath) && is_readable($filePath)) {
                $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
                $mime = match ($ext) {
                    'jpg', 'jpeg' => 'image/jpeg',
                    'png' => 'image/png',
                    'webp' => 'image/webp',
                    default => null,
                };

                if ($mime) {
                    $data['personal']['photo'] = 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($filePath));

                    return $data;
                }
            }
        }

        $data['personal']['photo'] = '';

        return $data;
    }

    protected function readPublicAsset(string $relativePath): string
    {
        $fullPath = public_path($relativePath);

        return File::exists($fullPath) ? File::get($fullPath) : '';
    }

    protected function resolveBinary(?string $configured, array $fallbacks): ?string
    {
        if (is_string($configured) && $configured !== '' && is_file($configured)) {
            return $configured;
        }

        foreach ($fallbacks as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }
}
