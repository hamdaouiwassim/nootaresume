<?php

namespace Tests\Feature;

use App\Models\Resume;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ResumeExportImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_export_resume_as_json(): void
    {
        $user = User::factory()->create();
        $resume = Resume::create([
            'user_id' => $user->id,
            'title' => 'Software Engineer Resume',
            'template' => 'classic',
            'color' => '#3b82f6',
            'data' => [
                'personal' => [
                    'fullName' => 'John Doe',
                    'jobTitle' => 'Full Stack Developer',
                    'email' => 'john@example.com',
                ],
                'summary' => 'Experienced web developer.',
                'skills' => ['PHP', 'Laravel', 'JavaScript'],
            ],
        ]);

        $response = $this->actingAs($user)->get(route('resumes.export.json', $resume));

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/json');
        $this->assertStringContainsString('software-engineer-resume.json', $response->headers->get('content-disposition'));
    }

    public function test_user_can_export_resume_as_ats_text(): void
    {
        $user = User::factory()->create();
        $resume = Resume::create([
            'user_id' => $user->id,
            'title' => 'Product Manager',
            'template' => 'modern',
            'color' => '#10b981',
            'data' => [
                'personal' => [
                    'fullName' => 'Jane Smith',
                    'jobTitle' => 'Lead Product Manager',
                    'email' => 'jane@example.com',
                    'phone' => '+1 555-0199',
                ],
                'summary' => 'Product leader with 8+ years experience.',
                'skills' => ['Roadmapping', 'Agile', 'SQL:80'],
            ],
        ]);

        $response = $this->actingAs($user)->get(route('resumes.export.txt', $resume));

        $response->assertStatus(200);
        $this->assertStringContainsString('product-manager-ats.txt', $response->headers->get('content-disposition'));
        $content = $response->streamedContent();
        $this->assertStringContainsString('JANE SMITH', $content);
        $this->assertStringContainsString('PROFESSIONAL SUMMARY', $content);
        $this->assertStringContainsString('Roadmapping, Agile, SQL', $content);
    }

    public function test_user_cannot_export_another_users_resume(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        $resume = Resume::create([
            'user_id' => $user1->id,
            'title' => 'Private Resume',
            'data' => [],
        ]);

        $response = $this->actingAs($user2)->get(route('resumes.export.json', $resume));
        $response->assertStatus(403);
    }

    public function test_user_can_import_json_resume(): void
    {
        $user = User::factory()->create();

        $resumePayload = [
            'title' => 'Imported Tech Resume',
            'template' => 'vancouver',
            'color' => '#6366f1',
            'data' => [
                'personal' => [
                    'fullName' => 'Alex Morgan',
                    'jobTitle' => 'DevOps Engineer',
                    'email' => 'alex@example.com',
                ],
                'summary' => 'Cloud infrastructure specialist.',
                'skills' => ['Docker', 'Kubernetes', 'AWS'],
            ],
        ];

        $file = UploadedFile::fake()->createWithContent('resume.json', json_encode($resumePayload));

        $response = $this->actingAs($user)->post(route('resumes.import'), [
            'resume_file' => $file,
        ]);

        $this->assertDatabaseHas('resumes', [
            'user_id' => $user->id,
            'title' => 'Imported Tech Resume',
            'template' => 'vancouver',
        ]);

        $createdResume = Resume::where('user_id', $user->id)->first();
        $response->assertRedirect(route('resumes.edit', $createdResume));
    }

    public function test_user_dashboard_renders_with_resumes_and_thumbnails(): void
    {
        $user = User::factory()->create();
        Resume::create([
            'user_id' => $user->id,
            'title' => 'Software Architect',
            'template' => 'vancouver',
            'color' => '#f59e0b',
            'data' => [
                'personal' => [
                    'fullName' => 'Sam Taylor',
                    'jobTitle' => 'Lead Architect',
                ],
            ],
        ]);

        $response = $this->actingAs($user)->get(route('resumes.index'));
        $response->assertStatus(200);
        $response->assertSee('Software Architect');
        $response->assertSee('resume-card-thumb');
        $response->assertSee('render.js');
    }

    public function test_editor_and_guest_editor_render_ats_checker_and_section_order(): void
    {
        $user = User::factory()->create();
        $resume = Resume::create([
            'user_id' => $user->id,
            'title' => 'Frontend Specialist',
            'template' => 'classic',
            'color' => '#3b82f6',
            'data' => ['personal' => ['fullName' => 'Sara Connor']],
        ]);

        // 1. Registered user editor
        $userEditor = $this->actingAs($user)->get(route('resumes.edit', $resume));
        $userEditor->assertStatus(200);
        $userEditor->assertSee('id="atsCheckerTrigger"', false);
        $userEditor->assertSee('id="atsCheckerModal"', false);
        $userEditor->assertSee('id="sectionOrderList"', false);
        $userEditor->assertSee('ATS Readiness & Content Score', false);

        // 2. Guest editor
        $guestEditor = $this->get(route('editor.guest'));
        $guestEditor->assertStatus(200);
        $guestEditor->assertSee('id="atsCheckerTrigger"', false);
        $guestEditor->assertSee('id="atsCheckerModal"', false);
        $guestEditor->assertSee('id="sectionOrderList"', false);
        $guestEditor->assertSee('ATS Readiness & Content Score', false);
    }

    public function test_editor_renders_and_persists_custom_fixed_terms_labels(): void
    {
        $user = User::factory()->create();
        $resume = Resume::create([
            'user_id' => $user->id,
            'title' => 'Multilingual CV',
            'template' => 'classic',
            'color' => '#3b82f6',
            'data' => ['personal' => ['fullName' => 'Marie Curie']],
        ]);

        // 1. Editor & guest editor render custom labels container
        $editorResp = $this->actingAs($user)->get(route('resumes.edit', $resume));
        $editorResp->assertStatus(200);
        $editorResp->assertSee('id="customLabelsGrid"', false);
        $editorResp->assertSee('id="resetLabelsBtn"', false);

        $guestResp = $this->get(route('editor.guest'));
        $guestResp->assertStatus(200);
        $guestResp->assertSee('id="customLabelsGrid"', false);

        // 2. Saving custom labels persists into resume data JSON
        $payload = [
            'title' => 'Multilingual CV',
            'template' => 'classic',
            'color' => '#3b82f6',
            'data' => [
                'personal' => ['fullName' => 'Marie Curie', 'email' => 'marie@example.com'],
                'summary' => 'Physicist and chemist.',
                'labels' => [
                    'profile' => 'À propos de moi',
                    'email' => 'Adresse courriel',
                    'present' => 'Présent',
                ],
            ],
        ];

        $updateResp = $this->actingAs($user)->putJson(route('resumes.update', $resume), $payload);
        $updateResp->assertStatus(200);

        $resume->refresh();
        $this->assertEquals('À propos de moi', $resume->data['labels']['profile']);
        $this->assertEquals('Adresse courriel', $resume->data['labels']['email']);
        $this->assertEquals('Présent', $resume->data['labels']['present']);
    }
}
