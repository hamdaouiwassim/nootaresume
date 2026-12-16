<?php

namespace Tests\Feature;

use App\Models\CoverLetter;
use App\Models\Resume;
use App\Models\User;
use App\Models\WorkCertificate;
use App\Services\DocumentPdfService;
use App\Services\ResumePdfService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class CoverLetterAndWorkCertificateTest extends TestCase
{
    use RefreshDatabase;

    public function test_cover_letter_crud_and_resume_prefill(): void
    {
        $user = User::factory()->create(['name' => 'Alex Doe', 'email' => 'alex@example.com']);
        $other = User::factory()->create();

        $resume = Resume::create([
            'user_id' => $user->id,
            'title' => 'Product Manager CV',
            'name' => 'Product Manager CV',
            'template' => 'classic',
            'data' => [
                'personal' => [
                    'fullName' => 'Alex Doe',
                    'jobTitle' => 'Senior Product Manager',
                    'email' => 'alex.pm@example.com',
                    'phone' => '+1 555 202 3030',
                ],
                'summary' => 'Product leader with 8 years in B2B SaaS.',
            ],
        ]);

        $this->actingAs($user)->get(route('cover-letters.index'))->assertStatus(200)->assertSee('Cover Letters');

        $createRes = $this->actingAs($user)->get(route('cover-letters.create', [
            'resume_id' => $resume->id,
            'template' => 'modern',
            'color' => '#0f3a5c',
        ]));

        $letter = CoverLetter::first();
        $this->assertNotNull($letter);
        $createRes->assertRedirect(route('cover-letters.edit', $letter));
        $this->assertEquals('modern', $letter->template);
        $this->assertEquals('alex.pm@example.com', $letter->data['sender']['email']);
        $this->assertEquals('Senior Product Manager', $letter->data['sender']['jobTitle']);

        $this->actingAs($user)->get(route('cover-letters.edit', $letter))->assertStatus(200)->assertSee('Download PDF');
        $this->actingAs($other)->get(route('cover-letters.edit', $letter))->assertStatus(403);

        $this->actingAs($user)->putJson(route('cover-letters.update', $letter), [
            'title' => 'Acme Cover Letter',
            'template' => 'atelier',
            'color' => '#9f1239',
            'data' => ['recipient' => ['company' => 'Acme Inc']],
        ])->assertStatus(200)->assertJson(['success' => true]);

        $letter->refresh();
        $this->assertEquals('Acme Cover Letter', $letter->title);
        $this->assertEquals('atelier', $letter->template);

        $this->actingAs($user)->post(route('cover-letters.duplicate', $letter))->assertRedirect(route('cover-letters.index'));
        $this->assertEquals(2, $user->coverLetters()->count());

        $this->actingAs($user)->delete(route('cover-letters.destroy', $letter))->assertRedirect(route('cover-letters.index'));
        $this->assertEquals(1, $user->coverLetters()->count());
    }

    public function test_work_certificate_crud_and_authorization(): void
    {
        $user = User::factory()->create(['name' => 'Jordan Lee']);
        $other = User::factory()->create();

        $this->actingAs($user)->get(route('work-certificates.index'))->assertStatus(200)->assertSee('Work Certificates');

        $createRes = $this->actingAs($user)->get(route('work-certificates.create', [
            'title' => 'Senior Engineer Certificate',
            'template' => 'official',
            'color' => '#18181b',
        ]));

        $cert = WorkCertificate::first();
        $this->assertNotNull($cert);
        $createRes->assertRedirect(route('work-certificates.edit', $cert));
        $this->assertEquals('Jordan Lee', $cert->data['employee']['fullName']);

        $this->actingAs($user)->get(route('work-certificates.edit', $cert))->assertStatus(200)->assertSee('Issuing company');
        $this->actingAs($other)->get(route('work-certificates.edit', $cert))->assertStatus(403);

        $this->actingAs($user)->putJson(route('work-certificates.update', $cert), [
            'title' => 'Verified Employment Certificate',
            'template' => 'executive',
            'color' => '#0f766e',
            'data' => ['company' => ['name' => 'Northstar Corp']],
        ])->assertStatus(200)->assertJson(['success' => true]);

        $cert->refresh();
        $this->assertEquals('Verified Employment Certificate', $cert->title);
        $this->assertEquals('executive', $cert->template);

        $this->actingAs($user)->post(route('work-certificates.duplicate', $cert))->assertRedirect(route('work-certificates.index'));
        $this->assertEquals(2, $user->workCertificates()->count());

        $this->actingAs($user)->delete(route('work-certificates.destroy', $cert))->assertRedirect(route('work-certificates.index'));
        $this->assertEquals(1, $user->workCertificates()->count());
    }

    public function test_guest_builders_and_pdf_export_endpoints(): void
    {
        $this->get(route('cover-letters.guest'))->assertStatus(200)->assertSee('Download PDF');
        $this->get(route('work-certificates.guest'))->assertStatus(200)->assertSee('Download PDF');

        $docService = new DocumentPdfService(new ResumePdfService());
        $clHtml = $docService->buildCoverLetterHtml([
            'title' => 'Designer Letter',
            'template' => 'classic',
            'color' => '#18181b',
            'data' => ['sender' => ['fullName' => 'Taylor Swift']],
        ]);
        $this->assertStringContainsString('window.CVDocs.renderCoverLetter', $clHtml);
        $this->assertStringContainsString('Taylor Swift', $clHtml);

        $wcHtml = $docService->buildWorkCertificateHtml([
            'title' => 'HR Verification',
            'template' => 'official',
            'color' => '#0f3a5c',
            'data' => ['company' => ['name' => 'Beacon Tech']],
        ]);
        $this->assertStringContainsString('window.CVDocs.renderWorkCertificate', $wcHtml);
        $this->assertStringContainsString('Beacon Tech', $wcHtml);

        $mockService = Mockery::mock(DocumentPdfService::class);
        $mockService->shouldReceive('generateCoverLetterFromPayload')->once()->andReturn("%PDF-1.4\n%CL");
        $mockService->shouldReceive('generateWorkCertificateFromPayload')->once()->andReturn("%PDF-1.4\n%WC");
        $mockService->shouldReceive('generateCoverLetter')->once()->andReturn("%PDF-1.4\n%AuthCL");
        $mockService->shouldReceive('generateWorkCertificate')->once()->andReturn("%PDF-1.4\n%AuthWC");
        $this->app->instance(DocumentPdfService::class, $mockService);

        $this->post(route('cover-letters.export-guest.pdf'), [
            'title' => 'Guest Cover Letter',
            'template' => 'classic',
        ])->assertStatus(200)->assertHeader('Content-Type', 'application/pdf');

        $this->post(route('work-certificates.export-guest.pdf'), [
            'title' => 'Guest Certificate',
            'template' => 'official',
        ])->assertStatus(200)->assertHeader('Content-Type', 'application/pdf');

        $user = User::factory()->create();
        $letter = CoverLetter::create(['user_id' => $user->id, 'title' => 'Auth CL']);
        $cert = WorkCertificate::create(['user_id' => $user->id, 'title' => 'Auth WC']);

        $this->actingAs($user)->get(route('cover-letters.export.pdf', $letter))
            ->assertStatus(200)
            ->assertHeader('Content-Type', 'application/pdf');

        $this->actingAs($user)->get(route('work-certificates.export.pdf', $cert))
            ->assertStatus(200)
            ->assertHeader('Content-Type', 'application/pdf');
    }
}

