<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\Resume;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoutesAndLinksTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_return_successful_responses(): void
    {
        $this->get('/')->assertStatus(200);
        $this->get('/templates')->assertStatus(200);
        $this->get('/pricing')->assertStatus(200)->assertSee('Pricing Plans');
        $this->get('/about')->assertStatus(200)->assertSee('About NootaResume');
        $this->get('/blog')->assertStatus(200);
        $this->get('/contact')->assertStatus(200);
        $this->get('/privacy')->assertStatus(200);
        $this->get('/terms')->assertStatus(200);
        $this->get('/login')->assertStatus(200);
        $this->get('/register')->assertStatus(200);
        $this->get('/editor')->assertStatus(200);
        $this->get('/editor/guest')->assertStatus(200);
    }

    public function test_legacy_html_routes_redirect_to_proper_laravel_routes(): void
    {
        $this->get('/index.html')->assertRedirect('/');
        $this->get('/templates.html')->assertRedirect('/templates');
        $this->get('/pricing.html')->assertRedirect('/pricing');
        $this->get('/about.html')->assertRedirect('/about');
        $this->get('/dashboard.html')->assertRedirect('/resumes');
        $this->get('/resumes.html')->assertRedirect('/resumes');
        $this->get('/account.html')->assertRedirect('/account');
        $this->get('/blog.html')->assertRedirect('/blog');
        $this->get('/contact.html')->assertRedirect('/contact');
        $this->get('/privacy.html')->assertRedirect('/privacy');
        $this->get('/terms.html')->assertRedirect('/terms');
        $this->get('/login.html')->assertRedirect('/login');
        $this->get('/register.html')->assertRedirect('/register');

        // Test post.html with slug
        $post = BlogPost::create([
            'title' => 'Sample Article',
            'slug' => 'sample-article',
            'excerpt' => 'An excerpt',
            'content' => '<p>Content</p>',
            'status' => 'published',
            'published_at' => now(),
        ]);
        $this->get('/post.html?slug=sample-article')->assertRedirect(route('blog.show', 'sample-article'));
        $this->get('/post.html')->assertRedirect('/blog');

        // Test editor.html
        $this->get('/editor.html')->assertRedirect(route('editor'));
    }

    public function test_guest_and_auth_resume_creation_routes(): void
    {
        // Guest visiting /resumes/create redirects to /editor/guest
        $this->get('/resumes/create?template=modern&color=%2310b981')
            ->assertRedirect(route('editor.guest', ['template' => 'modern', 'color' => '#10b981']));

        // Authenticated PRO user creates resume and redirects to editor
        $user = User::factory()->create(['is_pro' => true]);
        $response = $this->actingAs($user)->get('/resumes/create?template=executive&color=%230f3a5c&title=My+Executive+CV');
        
        $resume = Resume::where('user_id', $user->id)->first();
        $this->assertNotNull($resume);
        $this->assertEquals('executive', $resume->template);
        $response->assertRedirect(route('resumes.edit', $resume));
    }

    public function test_no_rendered_page_contains_broken_static_html_links(): void
    {
        $publicUrls = ['/', '/templates', '/blog', '/contact', '/privacy', '/terms', '/login', '/register'];

        foreach ($publicUrls as $url) {
            $response = $this->get($url);
            $response->assertStatus(200);

            // Ensure no href attribute points to static .html files
            $this->assertStringNotContainsString('href="index.html"', $response->getContent());
            $this->assertStringNotContainsString('href="templates.html"', $response->getContent());
            $this->assertStringNotContainsString('href="dashboard.html"', $response->getContent());
            $this->assertStringNotContainsString('href="editor.html"', $response->getContent());
            $this->assertStringNotContainsString('href="login.html"', $response->getContent());
            $this->assertStringNotContainsString('href="register.html"', $response->getContent());
            $this->assertStringNotContainsString('href="blog.html"', $response->getContent());
            $this->assertStringNotContainsString('href="post.html', $response->getContent());
            $this->assertStringNotContainsString('href="contact.html"', $response->getContent());
            $this->assertStringNotContainsString('href="privacy.html"', $response->getContent());
            $this->assertStringNotContainsString('href="terms.html"', $response->getContent());
        }
    }
}
