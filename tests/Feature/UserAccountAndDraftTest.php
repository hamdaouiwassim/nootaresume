<?php

namespace Tests\Feature;

use App\Models\Resume;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserAccountAndDraftTest extends TestCase
{
    use RefreshDatabase;

    public function test_oauth_user_without_password_can_set_new_password_directly(): void
    {
        $user = User::factory()->create([
            'password' => null,
            'oauth_provider' => 'google',
            'google_id' => '123456789',
        ]);

        $this->assertNull($user->password);

        $response = $this->actingAs($user)->put(route('account.password'), [
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertSessionHas('success');
        $user->refresh();
        $this->assertNotNull($user->password);
        $this->assertTrue(Hash::check('secret123', $user->password));
    }

    public function test_standard_user_with_password_requires_current_password_to_update(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('old-password'),
        ]);

        // Attempt without current password should fail
        $responseFail = $this->actingAs($user)->put(route('account.password'), [
            'password' => 'new-password123',
            'password_confirmation' => 'new-password123',
        ]);
        $responseFail->assertSessionHasErrors('current_password');

        // With correct current password should succeed
        $responseOk = $this->actingAs($user)->put(route('account.password'), [
            'current_password' => 'old-password',
            'password' => 'new-password123',
            'password_confirmation' => 'new-password123',
        ]);
        $responseOk->assertSessionHas('success');
        $user->refresh();
        $this->assertTrue(Hash::check('new-password123', $user->password));
    }

    public function test_account_deletion_cascades_and_removes_resumes_and_records(): void
    {
        $user = User::factory()->create();
        $resume = Resume::create([
            'user_id' => $user->id,
            'title' => 'Personal Resume to Delete',
            'template' => 'classic',
            'color' => '#3b82f6',
            'data' => [
                'personal' => ['fullName' => $user->name, 'email' => $user->email],
                'experience' => [
                    ['company' => 'Acme Inc', 'role' => 'Lead Developer'],
                ],
            ],
        ]);
        app(\App\Services\ResumeSyncService::class)->syncToRelational($resume);

        $this->assertDatabaseHas('resumes', ['id' => $resume->id]);
        $this->assertDatabaseHas('basic_infos', ['resume_id' => $resume->id]);
        $this->assertDatabaseHas('experiences', ['resume_id' => $resume->id]);

        $response = $this->actingAs($user)->delete(route('account.destroy'));
        $response->assertRedirect(route('home'));

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseMissing('resumes', ['id' => $resume->id]);
        $this->assertDatabaseMissing('basic_infos', ['resume_id' => $resume->id]);
        $this->assertDatabaseMissing('experiences', ['resume_id' => $resume->id]);
    }

    public function test_guest_resume_draft_is_saved_and_converted_to_user_resume_on_registration(): void
    {
        // 1. Guest saves draft
        $draftPayload = [
            'title' => 'Software Engineer Resume Draft',
            'template' => 'classic',
            'color' => '#10b981',
            'data' => [
                'personal' => ['fullName' => 'Alex Developer', 'jobTitle' => 'Software Engineer'],
            ],
        ];

        $saveResponse = $this->postJson(route('resumes.save-guest-draft'), $draftPayload);
        $saveResponse->assertStatus(200);
        $this->assertEquals($draftPayload, session('guest_resume'));

        // 2. Guest registers new account
        $regResponse = $this->post(route('register'), [
            'name' => 'Alex Developer',
            'email' => 'alex@example.com',
            'password' => 'password123',
        ]);

        $user = User::where('email', 'alex@example.com')->first();
        $this->assertNotNull($user);

        // Resume must have been created and linked to Alex
        $resume = Resume::where('user_id', $user->id)->first();
        $this->assertNotNull($resume);
        $this->assertEquals('Software Engineer Resume Draft', $resume->title);
        $this->assertEquals('#10b981', $resume->color);

        // User should be redirected straight into the editor
        $regResponse->assertRedirect(route('resumes.edit', $resume));
    }

    public function test_social_auth_redirects_gracefully_when_credentials_are_unconfigured(): void
    {
        config(['services.google.client_id' => null]);
        config(['services.google.client_secret' => null]);

        $responseGoogle = $this->get(route('auth.google'));
        $responseGoogle->assertRedirect(route('login'));
        $responseGoogle->assertSessionHas('error');

        config(['services.linkedin-openid.client_id' => null]);
        config(['services.linkedin-openid.client_secret' => null]);

        $responseLinkedin = $this->get(route('auth.linkedin'));
        $responseLinkedin->assertRedirect(route('login'));
        $responseLinkedin->assertSessionHas('error');
    }

    public function test_resume_section_order_can_be_updated_and_persisted(): void
    {
        $user = User::factory()->create();
        $resume = Resume::create([
            'user_id' => $user->id,
            'title' => 'My Software CV',
            'template' => 'classic',
            'color' => '#3b82f6',
            'data' => ['personal' => ['fullName' => 'Jane Dev']],
        ]);

        $customOrder = ['skills', 'experience', 'education', 'projects', 'profile', 'certificates', 'languages', 'hobbies'];

        $response = $this->actingAs($user)->putJson(route('resumes.update', $resume), [
            'section_order' => $customOrder,
        ]);

        $response->assertStatus(200);
        $resume->refresh();
        $this->assertEquals($customOrder, $resume->section_order);
    }

    public function test_guest_draft_with_custom_section_order_converts_to_registered_resume(): void
    {
        $customOrder = ['skills', 'profile', 'experience', 'education'];
        $draftPayload = [
            'title' => 'Custom Layout Resume',
            'template' => 'classic',
            'color' => '#10b981',
            'section_order' => $customOrder,
            'data' => [
                'personal' => ['fullName' => 'Jordan Casey'],
            ],
        ];

        $saveResponse = $this->postJson(route('resumes.save-guest-draft'), $draftPayload);
        $saveResponse->assertStatus(200);

        $regResponse = $this->post(route('register'), [
            'name' => 'Jordan Casey',
            'email' => 'jordan@example.com',
            'password' => 'securepass123',
        ]);

        $user = User::where('email', 'jordan@example.com')->first();
        $this->assertNotNull($user);

        $resume = Resume::where('user_id', $user->id)->first();
        $this->assertNotNull($resume);
        $this->assertEquals('Custom Layout Resume', $resume->title);
        $this->assertEquals($customOrder, $resume->section_order);
    }
}
