<?php

namespace Tests\Feature;

use App\Models\Resume;
use App\Models\User;
use App\Services\LegacyDatabaseImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AdminResumeTest extends TestCase
{
    use RefreshDatabase;

    protected function makeAdmin(): User
    {
        return User::factory()->create([
            'is_admin' => true,
        ]);
    }

    protected function makeRegularUser(): User
    {
        return User::factory()->create([
            'is_admin' => false,
        ]);
    }

    public function test_guests_and_regular_users_cannot_access_admin_resumes(): void
    {
        $responseGuest = $this->get(route('admin.resumes.index'));
        $responseGuest->assertRedirect(route('login'));

        $user = $this->makeRegularUser();
        $responseUser = $this->actingAs($user)->get(route('admin.resumes.index'));
        $responseUser->assertStatus(403);
    }

    public function test_admin_can_view_generated_cv_directory(): void
    {
        $admin = $this->makeAdmin();

        $resumeUser = User::factory()->create(['name' => 'Jane Candidate', 'is_pro' => true]);
        $resume = Resume::create([
            'user_id' => $resumeUser->id,
            'title' => 'Senior Frontend Architect',
            'name' => 'Senior Frontend Architect',
            'template' => 'classic',
            'color' => '#3b82f6',
            'data' => [
                'personal' => ['fullName' => 'Jane Candidate', 'jobTitle' => 'Frontend Architect'],
            ],
        ]);

        $response = $this->actingAs($admin)->get(route('admin.resumes.index'));
        $response->assertStatus(200);
        $response->assertSee('Generated CVs & Resumes');
        $response->assertSee('Senior Frontend Architect');
        $response->assertSee('Jane Candidate');
    }

    public function test_admin_can_filter_resumes_by_search_and_plan(): void
    {
        $admin = $this->makeAdmin();

        $proUser = User::factory()->create(['name' => 'Pro User', 'is_pro' => true]);
        $standardUser = User::factory()->create(['name' => 'Free User', 'is_pro' => false]);

        $proResume = Resume::create([
            'user_id' => $proUser->id,
            'title' => 'Executive Vice President CV',
            'name' => 'Executive Vice President CV',
            'template' => 'executive-split',
            'color' => '#0f172a',
            'data' => [],
        ]);

        $standardResume = Resume::create([
            'user_id' => $standardUser->id,
            'title' => 'Entry Level Junior CV',
            'name' => 'Entry Level Junior CV',
            'template' => 'classic',
            'color' => '#2563eb',
            'data' => [],
        ]);

        // Search by keyword
        $responseSearch = $this->actingAs($admin)->get(route('admin.resumes.index', ['search' => 'Executive']));
        $responseSearch->assertSee('Executive Vice President CV');
        $responseSearch->assertDontSee('Entry Level Junior CV');

        // Filter by PRO plan
        $responsePro = $this->actingAs($admin)->get(route('admin.resumes.index', ['plan' => 'pro']));
        $responsePro->assertSee('Executive Vice President CV');
        $responsePro->assertDontSee('Entry Level Junior CV');

        // Filter by Standard plan
        $responseStandard = $this->actingAs($admin)->get(route('admin.resumes.index', ['plan' => 'standard']));
        $responseStandard->assertSee('Entry Level Junior CV');
        $responseStandard->assertDontSee('Executive Vice President CV');
    }

    public function test_admin_can_inspect_resume_json_and_download_exports(): void
    {
        $admin = $this->makeAdmin();
        $user = User::factory()->create(['name' => 'Export Candidate']);
        $resume = Resume::create([
            'user_id' => $user->id,
            'title' => 'Downloadable Resume',
            'name' => 'Downloadable Resume',
            'template' => 'classic',
            'color' => '#10b981',
            'data' => [
                'personal' => ['fullName' => 'Export Candidate', 'email' => 'export@example.com'],
            ],
        ]);

        // Inspect JSON
        $responseShowJson = $this->actingAs($admin)->get(route('admin.resumes.show', $resume), [
            'Accept' => 'application/json',
        ]);
        $responseShowJson->assertStatus(200);
        $this->assertEquals('Downloadable Resume', $responseShowJson->json('resume.title'));

        // Inspect HTML View (Direct navigation)
        $responseShowHtml = $this->actingAs($admin)->get(route('admin.resumes.show', $resume));
        $responseShowHtml->assertStatus(200);
        $responseShowHtml->assertSee('Downloadable Resume');
        $responseShowHtml->assertSee('Export Candidate');

        // Download TXT
        $responseTxt = $this->actingAs($admin)->get(route('admin.resumes.export-txt', $resume));
        $responseTxt->assertStatus(200);
        $this->assertStringContainsString('text/plain', $responseTxt->headers->get('content-type'));

        // Download JSON
        $responseJson = $this->actingAs($admin)->get(route('admin.resumes.export-json', $resume));
        $responseJson->assertStatus(200);
        $this->assertStringContainsString('application/json', $responseJson->headers->get('content-type'));
    }

    public function test_admin_can_delete_cv(): void
    {
        $admin = $this->makeAdmin();
        $resume = Resume::create([
            'user_id' => $admin->id,
            'title' => 'To Be Deleted',
            'name' => 'To Be Deleted',
            'template' => 'classic',
            'color' => '#ef4444',
            'data' => [],
        ]);

        $response = $this->actingAs($admin)->delete(route('admin.resumes.destroy', $resume));
        $response->assertRedirect(route('admin.resumes.index'));
        $response->assertSessionHas('success');

        $this->assertSoftDeleted('resumes', ['id' => $resume->id]);
    }

    public function test_imported_legacy_cv_defaults_to_classic_for_standard_user_and_pro_mode_for_other(): void
    {
        $admin = $this->makeAdmin();

        $sql = <<<'SQL'
INSERT INTO `users` (`id`, `name`, `email`, `is_admin`, `is_pro`, `password`, `created_at`, `updated_at`) VALUES
  (910, 'Standard User', 'standard@legacy.test', 0, 0, '$2y$12$abcdef12345678901234567890', '2026-01-01 10:00:00', '2026-01-01 10:00:00'),
  (920, 'Pro User', 'pro@legacy.test', 0, 1, '$2y$12$abcdef12345678901234567890', '2026-01-01 10:00:00', '2026-01-01 10:00:00');

INSERT INTO `resumes` (`id`, `template_id`, `name`, `user_id`, `created_at`, `updated_at`) VALUES
  (510, 18, 'Standard User Legacy CV', 910, '2026-01-01 10:00:00', '2026-01-01 10:00:00'),
  (520, 18, 'Pro User Legacy CV', 920, '2026-01-01 10:00:00', '2026-01-01 10:00:00');
SQL;

        $file = UploadedFile::fake()->createWithContent('backup.sql', $sql);

        $response = $this->actingAs($admin)->post(route('admin.import.process'), [
            'mode' => 'upsert',
            'sql_file' => $file,
        ], ['Accept' => 'application/json']);

        $response->assertStatus(200);

        // Standard user CV MUST be classic by default
        $standardResume = Resume::where('user_id', 910)->first();
        $this->assertNotNull($standardResume);
        $this->assertEquals('classic', $standardResume->template);

        // Pro user CV gets the other template (executive-split)
        $proResume = Resume::where('user_id', 920)->first();
        $this->assertNotNull($proResume);
        $this->assertEquals('executive-split', $proResume->template);
    }
}
