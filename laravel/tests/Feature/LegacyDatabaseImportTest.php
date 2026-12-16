<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\Resume;
use App\Models\User;
use App\Services\LegacyDatabaseImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class LegacyDatabaseImportTest extends TestCase
{
    use RefreshDatabase;

    protected function makeAdmin(): User
    {
        return User::factory()->create([
            'name' => 'Super Admin',
            'email' => 'superadmin@example.com',
            'is_admin' => true,
        ]);
    }

    protected function makeRegularUser(): User
    {
        return User::factory()->create([
            'is_admin' => false,
        ]);
    }

    public function test_guests_cannot_access_legacy_database_import(): void
    {
        $response = $this->get(route('admin.import.index'));
        $response->assertRedirect(route('login'));

        $postResponse = $this->post(route('admin.import.analyze'));
        $postResponse->assertRedirect(route('login'));
    }

    public function test_regular_users_are_forbidden_from_import_feature(): void
    {
        $user = $this->makeRegularUser();

        $response = $this->actingAs($user)->get(route('admin.import.index'));
        $response->assertStatus(403);

        $responseAnalyze = $this->actingAs($user)->post(route('admin.import.analyze'));
        $responseAnalyze->assertStatus(403);

        $responseImport = $this->actingAs($user)->post(route('admin.import.process'));
        $responseImport->assertStatus(403);
    }

    public function test_admin_can_view_import_interface(): void
    {
        $admin = $this->makeAdmin();

        $response = $this->actingAs($admin)->get(route('admin.import.index'));
        $response->assertStatus(200);
        $response->assertSee('Legacy Database Import');
        $response->assertSee('Choose Import Strategy');
    }

    public function test_analyze_identifies_adequate_tables_and_eliminates_extra_data(): void
    {
        $admin = $this->makeAdmin();

        $sampleSql = <<<'SQL'
INSERT INTO `users` (`id`, `name`, `email`, `is_admin`, `is_recruiter`, `legacy_token`, `password`, `created_at`, `updated_at`) VALUES
  (991, 'John Doe', 'johndoe@test.com', 0, 1, 'tok_12345', '$2y$12$abcdef12345678901234567890', '2026-01-01 10:00:00', '2026-01-01 10:00:00');

INSERT INTO `cover_letters` (`id`, `user_id`, `title`, `content`) VALUES
  (1, 991, 'My Old Cover Letter', 'This is obsolete cover letter content.');

INSERT INTO `resumes` (`id`, `template_id`, `name`, `user_id`, `created_at`, `updated_at`) VALUES
  (881, 17, 'Senior Engineer Resume', 991, '2026-01-01 10:00:00', '2026-01-01 10:00:00');

INSERT INTO `basic_infos` (`id`, `resume_id`, `full_name`, `email`, `phone`, `job_title`, `professional_summary`, `created_at`, `updated_at`) VALUES
  (771, 881, 'John Doe', 'johndoe@test.com', '+123456789', 'Lead Architect', 'Experienced software architect.', '2026-01-01 10:00:00', '2026-01-01 10:00:00');
SQL;

        $file = UploadedFile::fake()->createWithContent('backup.sql', $sampleSql);

        $response = $this->actingAs($admin)->post(route('admin.import.analyze'), [
            'sql_file' => $file,
        ], ['Accept' => 'application/json']);

        $response->assertStatus(200);
        $data = $response->json();

        $this->assertTrue($data['success']);
        $this->assertEquals(4, $data['analysis']['summary']['total_tables_found']);
        $this->assertEquals(3, $data['analysis']['summary']['adequate_tables_count']);
        $this->assertEquals(1, $data['analysis']['summary']['eliminated_tables_count']);

        // Assert cover_letters is eliminated
        $eliminatedNames = array_column($data['analysis']['eliminated_tables'], 'table');
        $this->assertContains('cover_letters', $eliminatedNames);

        // Assert users table has eliminated columns
        $this->assertContains('is_recruiter', $data['analysis']['adequate_tables']['users']['extra_columns_eliminated']);
        $this->assertContains('legacy_token', $data['analysis']['adequate_tables']['users']['extra_columns_eliminated']);
    }

    public function test_import_executes_successfully_and_reconstructs_resume_data(): void
    {
        $admin = $this->makeAdmin();

        $sampleSql = <<<'SQL'
INSERT INTO `users` (`id`, `name`, `email`, `is_admin`, `is_recruiter`, `password`, `created_at`, `updated_at`) VALUES
  (992, 'Alice Smith', 'alice@test.com', 0, 0, '$2y$12$abcdef12345678901234567890', '2026-01-01 10:00:00', '2026-01-01 10:00:00');

INSERT INTO `cover_letters` (`id`, `user_id`, `title`, `content`) VALUES
  (99, 992, 'Cover Letter to Delete', 'Obsolete data');

INSERT INTO `resumes` (`id`, `template_id`, `name`, `user_id`, `created_at`, `updated_at`) VALUES
  (882, 17, 'Full Stack Resume', 992, '2026-01-01 10:00:00', '2026-01-01 10:00:00');

INSERT INTO `basic_infos` (`id`, `resume_id`, `full_name`, `email`, `phone`, `job_title`, `professional_summary`, `avatar`, `location`, `linkedin`, `created_at`, `updated_at`) VALUES
  (772, 882, 'Alice Smith', 'alice@test.com', '+987654321', 'Full Stack Developer', 'Passionate full stack dev.', '/photos/alice.jpg', 'Paris, France', 'https://linkedin.com/in/alice', '2026-01-01 10:00:00', '2026-01-01 10:00:00');

INSERT INTO `skills` (`id`, `resume_id`, `name`, `proficiency`, `created_at`, `updated_at`) VALUES
  (551, 882, 'Laravel', '90', '2026-01-01 10:00:00', '2026-01-01 10:00:00'),
  (552, 882, 'Vue.js', '85', '2026-01-01 10:00:00', '2026-01-01 10:00:00');
SQL;

        $file = UploadedFile::fake()->createWithContent('backup.sql', $sampleSql);

        $response = $this->actingAs($admin)->post(route('admin.import.process'), [
            'mode' => 'upsert',
            'sql_file' => $file,
        ], ['Accept' => 'application/json']);

        $response->assertStatus(200);
        $json = $response->json();
        $this->assertTrue($json['success']);

        // Verify User was imported
        $this->assertDatabaseHas('users', [
            'email' => 'alice@test.com',
            'name' => 'Alice Smith',
        ]);

        // Verify Resume was imported
        $resume = Resume::where('user_id', 992)->first();
        $this->assertNotNull($resume);
        $this->assertEquals('Full Stack Resume', $resume->title);
        $this->assertEquals('classic', $resume->template);

        // Verify resume.data JSON was reconstructed from basic_infos and skills
        $this->assertNotNull($resume->data);
        $this->assertEquals('Alice Smith', $resume->data['personal']['fullName'] ?? null);
        $this->assertEquals('Full Stack Developer', $resume->data['personal']['jobTitle'] ?? null);
        $this->assertEquals('Passionate full stack dev.', $resume->data['summary'] ?? null);
        $this->assertCount(2, $resume->data['skills'] ?? []);

        // Verify legacy cover_letters data from the SQL dump was eliminated (not imported)
        $this->assertDatabaseCount('cover_letters', 0);
        $this->assertDatabaseMissing('cover_letters', ['id' => 99]);
    }
}
