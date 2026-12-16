<?php

namespace Tests\Feature;

use App\Models\Resume;
use App\Models\User;
use App\Services\ResumePdfService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class PdfExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_pdf_service_builds_self_contained_html_with_render_and_pagination(): void
    {
        $service = new ResumePdfService();

        $html = $service->buildHtml([
            'title' => 'Senior Engineer Resume',
            'template' => 'classic-minimal',
            'color' => '#0f3a5c',
            'pageBreaks' => ['projects'],
            'data' => [
                'personal' => [
                    'fullName' => 'Jane Doe',
                    'jobTitle' => 'Staff Engineer',
                    'email' => 'jane@example.com',
                ],
                'summary' => 'Distributed systems architect.',
            ],
        ]);

        $this->assertStringContainsString('window.CVRender.render', $html);
        $this->assertStringContainsString('window.CVRender.paginate', $html);
        $this->assertStringContainsString('Jane Doe', $html);
        $this->assertStringContainsString('"template":"classic"', $html);
        $this->assertStringContainsString('"pageBreaks":["projects"]', $html);
    }

    public function test_authenticated_free_user_downloads_pdf_once_then_hits_paywall(): void
    {
        $user = User::factory()->create([
            'free_downloads_used' => 0,
            'has_lifetime_access' => false,
            'sprint_expires_at' => null,
            'unlocked_template_slugs' => [],
        ]);

        $resume = Resume::create([
            'user_id' => $user->id,
            'title' => 'My First Resume',
            'name' => 'My First Resume',
            'template' => 'classic',
            'color' => '#1f2937',
            'data' => ['personal' => ['fullName' => 'Alex Smith']],
        ]);

        $mockService = Mockery::mock(ResumePdfService::class);
        $mockService->shouldReceive('generate')
            ->once()
            ->andReturn("%PDF-1.4\n%Mocked PDF bytes");
        $this->app->instance(ResumePdfService::class, $mockService);

        $response = $this->actingAs($user)
            ->withHeaders([
                'Accept' => 'application/pdf',
                'X-Requested-With' => 'XMLHttpRequest',
            ])
            ->get(route('resumes.export.pdf', ['resume' => $resume->id]));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString(
            'attachment; filename="my-first-resume-ATS.pdf"',
            (string) $response->headers->get('Content-Disposition')
        );
        $this->assertStringStartsWith('%PDF-', $response->getContent());

        $user->refresh();
        $this->assertEquals(1, $user->free_downloads_used);

        // Second export triggers paywall via AJAX 403 JSON
        $blocked = $this->actingAs($user)
            ->withHeaders([
                'Accept' => 'application/pdf',
                'X-Requested-With' => 'XMLHttpRequest',
            ])
            ->get(route('resumes.export.pdf', ['resume' => $resume->id]));

        $blocked->assertStatus(403);
        $blocked->assertJson([
            'error' => 'paywall_required',
            'open_paywall' => true,
        ]);
    }

    public function test_guest_pdf_export_endpoint_streams_pdf_binary(): void
    {
        $mockService = Mockery::mock(ResumePdfService::class);
        $mockService->shouldReceive('generateFromPayload')
            ->once()
            ->andReturn("%PDF-1.4\n%Guest PDF");
        $this->app->instance(ResumePdfService::class, $mockService);

        $response = $this->post(route('editor.export.pdf'), [
            'title' => 'Guest Product Designer',
            'template' => 'classic',
            'color' => '#3b82f6',
            'data' => ['personal' => ['fullName' => 'Guest User']],
        ], ['Accept' => 'application/pdf']);

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString(
            'attachment; filename="guest-product-designer-ATS.pdf"',
            (string) $response->headers->get('Content-Disposition')
        );
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_editor_views_expose_pdf_export_endpoints(): void
    {
        $user = User::factory()->create();
        $resume = Resume::create([
            'user_id' => $user->id,
            'title' => 'Product Lead',
            'name' => 'Product Lead',
            'template' => 'classic',
        ]);

        $authEditor = $this->actingAs($user)->get(route('resumes.edit', $resume));
        $authEditor->assertStatus(200);
        $authEditor->assertSee('window.EXPORT_PDF_URL', false);

        $guestEditor = $this->get(route('editor'));
        $guestEditor->assertStatus(200);
        $guestEditor->assertSee('window.GUEST_EXPORT_PDF_URL', false);
    }
}

