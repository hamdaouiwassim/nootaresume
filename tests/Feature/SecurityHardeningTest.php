<?php

namespace Tests\Feature;

use App\Models\Resume;
use App\Models\User;
use App\Services\ResumePdfService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_orphaned_resume_with_null_user_id_cannot_be_accessed_by_other_users(): void
    {
        $user = User::factory()->create();
        $orphaned = Resume::create([
            'user_id' => null,
            'title' => 'Orphaned Resume',
            'name' => 'Orphaned Resume',
            'template' => 'classic',
        ]);

        $this->actingAs($user)->get(route('resumes.edit', $orphaned))->assertStatus(403);
        $this->actingAs($user)->putJson(route('resumes.update', $orphaned), ['title' => 'Hacked'])->assertStatus(403);
        $this->actingAs($user)->delete(route('resumes.destroy', $orphaned))->assertStatus(403);
    }

    public function test_single_template_pass_user_keeps_unlocked_template_on_create_and_update(): void
    {
        $user = User::factory()->create([
            'is_pro' => false,
            'unlocked_template_slugs' => ['executive'],
        ]);

        $createRes = $this->actingAs($user)->get(route('resumes.create', ['template' => 'executive']));
        $resume = Resume::where('user_id', $user->id)->first();

        $this->assertNotNull($resume);
        $createRes->assertRedirect(route('resumes.edit', $resume));
        $this->assertEquals('executive', $resume->template);

        $this->actingAs($user)->putJson(route('resumes.update', $resume), [
            'template' => 'executive',
            'title' => 'Updated Executive',
        ])->assertStatus(200);

        $this->assertEquals('executive', $resume->fresh()->template);

        // Locked template still resets to classic
        $this->actingAs($user)->putJson(route('resumes.update', $resume), [
            'template' => 'vancouver',
        ])->assertStatus(200);

        $this->assertEquals('classic', $resume->fresh()->template);
    }

    public function test_pdf_service_strips_external_photo_urls_to_prevent_ssrf(): void
    {
        $pdfService = new ResumePdfService;

        $html = $pdfService->buildHtml([
            'title' => 'SSRF Test',
            'template' => 'classic',
            'data' => [
                'personal' => [
                    'fullName' => 'Test User',
                    'photo' => 'http://169.254.169.254/latest/meta-data/',
                ],
            ],
        ]);

        $this->assertStringNotContainsString('169.254.169.254', $html);
    }
}
