<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_sitemap_xml_lists_public_pages_and_published_posts_only(): void
    {
        Cache::forget('sitemap.xml');

        $author = User::factory()->create();

        BlogPost::create([
            'user_id' => $author->id,
            'title' => 'Published SEO Guide',
            'slug' => 'published-seo-guide',
            'category' => 'Career',
            'excerpt' => 'Published excerpt',
            'content' => '<p>Body</p>',
            'status' => 'published',
            'published_at' => now()->subDay(),
        ]);

        BlogPost::create([
            'user_id' => $author->id,
            'title' => 'Draft SEO Guide',
            'slug' => 'draft-seo-guide',
            'category' => 'Career',
            'excerpt' => 'Draft excerpt',
            'content' => '<p>Body</p>',
            'status' => 'draft',
            'published_at' => null,
        ]);

        $response = $this->get(route('sitemap'));

        $response->assertStatus(200);
        $this->assertStringContainsString('application/xml', (string) $response->headers->get('Content-Type'));
        $response->assertSee(route('home'), false);
        $response->assertSee(route('templates.index'), false);
        $response->assertSee(route('pricing'), false);
        $response->assertSee(route('blog.show', 'published-seo-guide'), false);
        $response->assertDontSee('draft-seo-guide', false);
    }

    public function test_home_and_pricing_pages_render_canonical_og_twitter_and_json_ld(): void
    {
        $home = $this->get(route('home'));
        $home->assertStatus(200);
        $home->assertSee('<link rel="canonical"', false);
        $home->assertSee('property="og:title"', false);
        $home->assertSee('name="twitter:card"', false);
        $home->assertSee('application/ld+json', false);
        $home->assertSee('SoftwareApplication', false);
        $home->assertSee('FAQPage', false);

        $pricing = $this->get(route('pricing'));
        $pricing->assertStatus(200);
        $pricing->assertSee('<link rel="canonical"', false);
        $pricing->assertSee('application/ld+json', false);
        $pricing->assertSee('FAQPage', false);
    }

    public function test_auth_and_guest_editor_pages_emit_noindex(): void
    {
        $login = $this->get(route('login'));
        $login->assertStatus(200)
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->assertDontSee('<link rel="canonical"', false);

        $register = $this->get(route('register'));
        $register->assertStatus(200)
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->assertDontSee('<link rel="canonical"', false);

        $this->get(route('editor'))
            ->assertStatus(200)
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->assertDontSee('<link rel="canonical"', false);
    }

    public function test_canonical_url_strips_tracking_params_and_uses_configured_app_url(): void
    {
        config(['app.url' => 'https://nootaresume.com']);

        $response = $this->get(route('pricing', ['utm_source' => 'google', 'ref' => 'abc']));
        $response->assertStatus(200);
        $response->assertSee('<link rel="canonical" href="https://nootaresume.com/pricing">', false);

        $blogPage2 = $this->get(route('blog.index', ['page' => 2, 'utm_medium' => 'social']));
        $blogPage2->assertStatus(200);
        $blogPage2->assertSee('<link rel="canonical" href="https://nootaresume.com/blog?page=2">', false);
    }
}
