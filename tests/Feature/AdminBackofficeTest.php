<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\ContactMessage;
use App\Models\Review;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminBackofficeTest extends TestCase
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

    public function test_non_admin_cannot_access_admin_backoffice(): void
    {
        $user = $this->makeRegularUser();

        $response = $this->actingAs($user)->get(route('admin.dashboard'));
        $response->assertStatus(403);

        $responseBlog = $this->actingAs($user)->get(route('admin.blog.index'));
        $responseBlog->assertStatus(403);

        $responseContacts = $this->actingAs($user)->get(route('admin.contacts.index'));
        $responseContacts->assertStatus(403);

        $responseReviews = $this->actingAs($user)->get(route('admin.reviews.index'));
        $responseReviews->assertStatus(403);

        $responseSubscribers = $this->actingAs($user)->get(route('admin.subscribers.index'));
        $responseSubscribers->assertStatus(403);
    }

    public function test_guest_is_redirected_from_admin(): void
    {
        $response = $this->get(route('admin.dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_admin_user_seeder_creates_admin_account(): void
    {
        $this->seed(\Database\Seeders\AdminUserSeeder::class);

        $this->assertDatabaseHas('users', [
            'email' => 'admin@heresume.com',
            'is_admin' => true,
            'is_pro' => true,
        ]);

        $this->assertDatabaseHas('admins', [
            'role' => 'super_admin',
        ]);
    }

    public function test_admin_can_access_dashboard_overview(): void
    {
        $admin = $this->makeAdmin();

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));
        $response->assertStatus(200);
        $response->assertSee('Dashboard Overview');
    }

    // --- BLOG MANAGEMENT ---

    public function test_admin_can_list_blog_posts(): void
    {
        $admin = $this->makeAdmin();
        $post = BlogPost::create([
            'user_id' => $admin->id,
            'title' => 'Mastering Technical Resumes',
            'slug' => 'mastering-technical-resumes',
            'category' => 'Resume Tips',
            'excerpt' => 'How to craft a great resume.',
            'content' => '<p>Full content of the article.</p>',
            'status' => 'published',
            'published_at' => now(),
        ]);

        $response = $this->actingAs($admin)->get(route('admin.blog.index'));
        $response->assertStatus(200);
        $response->assertSee('Mastering Technical Resumes');
    }

    public function test_admin_can_create_blog_post(): void
    {
        $admin = $this->makeAdmin();

        $response = $this->actingAs($admin)->post(route('admin.blog.store'), [
            'title' => 'New Advice for 2026',
            'category' => 'Career Advice',
            'excerpt' => 'A guide for job seekers.',
            'content' => '<p>Here is great career advice.</p>',
            'status' => 'published',
        ]);

        $response->assertRedirect(route('admin.blog.index'));
        $this->assertDatabaseHas('blog_posts', [
            'title' => 'New Advice for 2026',
            'category' => 'Career Advice',
            'status' => 'published',
        ]);
    }

    public function test_admin_can_edit_and_update_blog_post(): void
    {
        $admin = $this->makeAdmin();
        $post = BlogPost::create([
            'user_id' => $admin->id,
            'title' => 'Initial Title',
            'slug' => 'initial-title',
            'category' => 'General',
            'content' => 'Old content',
            'status' => 'draft',
        ]);

        $editView = $this->actingAs($admin)->get(route('admin.blog.edit', $post));
        $editView->assertStatus(200);
        $editView->assertSee('Initial Title');

        $updateResponse = $this->actingAs($admin)->put(route('admin.blog.update', $post), [
            'title' => 'Updated Article Title',
            'slug' => 'updated-article-title',
            'category' => 'Interviews',
            'content' => 'Updated full content here',
            'status' => 'published',
        ]);

        $updateResponse->assertRedirect(route('admin.blog.index'));
        $this->assertDatabaseHas('blog_posts', [
            'id' => $post->id,
            'title' => 'Updated Article Title',
            'status' => 'published',
        ]);
    }

    public function test_admin_can_toggle_post_status(): void
    {
        $admin = $this->makeAdmin();
        $post = BlogPost::create([
            'user_id' => $admin->id,
            'title' => 'Toggle Me',
            'slug' => 'toggle-me',
            'category' => 'General',
            'content' => 'Content',
            'status' => 'draft',
        ]);

        $response = $this->actingAs($admin)->patch(route('admin.blog.toggle-status', $post));
        $response->assertSessionHas('success');
        $this->assertEquals('published', $post->fresh()->status);

        $response2 = $this->actingAs($admin)->patch(route('admin.blog.toggle-status', $post));
        $response2->assertSessionHas('success');
        $this->assertEquals('draft', $post->fresh()->status);
    }

    public function test_admin_can_delete_blog_post(): void
    {
        $admin = $this->makeAdmin();
        $post = BlogPost::create([
            'user_id' => $admin->id,
            'title' => 'Post to delete',
            'slug' => 'post-to-delete',
            'category' => 'General',
            'content' => 'Content',
            'status' => 'draft',
        ]);

        $response = $this->actingAs($admin)->delete(route('admin.blog.destroy', $post));
        $response->assertRedirect(route('admin.blog.index'));
        $this->assertSoftDeleted('blog_posts', ['id' => $post->id]);
    }

    // --- CONTACT INQUIRIES MANAGEMENT ---

    public function test_admin_can_view_contact_inquiries_and_details(): void
    {
        $admin = $this->makeAdmin();
        $contact = ContactMessage::create([
            'name' => 'Alice Johnson',
            'email' => 'alice@example.com',
            'subject' => 'Partnership question',
            'message' => 'Hello, I would like to partner with NootaResume.',
        ]);

        $listResponse = $this->actingAs($admin)->get(route('admin.contacts.index'));
        $listResponse->assertStatus(200);
        $listResponse->assertSee('Alice Johnson');
        $listResponse->assertSee('Partnership question');

        $showResponse = $this->actingAs($admin)->get(route('admin.contacts.show', $contact));
        $showResponse->assertStatus(200);
        $showResponse->assertSee('Hello, I would like to partner with NootaResume.');
        $showResponse->assertSee('alice@example.com');
    }

    public function test_admin_can_delete_contact_message(): void
    {
        $admin = $this->makeAdmin();
        $contact = ContactMessage::create([
            'name' => 'Spam Bot',
            'email' => 'spam@example.com',
            'subject' => 'Spam',
            'message' => 'Buy our services',
        ]);

        $response = $this->actingAs($admin)->delete(route('admin.contacts.destroy', $contact));
        $response->assertRedirect(route('admin.contacts.index'));
        $this->assertDatabaseMissing('contact_messages', ['id' => $contact->id]);
    }

    // --- REVIEWS MODERATION ---

    public function test_admin_can_moderate_and_toggle_public_review(): void
    {
        $admin = $this->makeAdmin();
        $user = $this->makeRegularUser();

        $review = Review::create([
            'user_id' => $user->id,
            'rating' => 5,
            'title' => 'Landed a dream job!',
            'comment' => 'The templates and ATS export are incredible.',
            'is_public' => false,
        ]);

        $listResponse = $this->actingAs($admin)->get(route('admin.reviews.index'));
        $listResponse->assertStatus(200);
        $listResponse->assertSee('Landed a dream job!');

        // Approve and make public
        $patchResponse = $this->actingAs($admin)->patch(route('admin.reviews.toggle-public', $review));
        $patchResponse->assertSessionHas('success');
        $this->assertTrue($review->fresh()->is_public);

        // Hide back
        $this->actingAs($admin)->patch(route('admin.reviews.toggle-public', $review));
        $this->assertFalse($review->fresh()->is_public);
    }

    public function test_admin_can_delete_review(): void
    {
        $admin = $this->makeAdmin();
        $user = $this->makeRegularUser();

        $review = Review::create([
            'user_id' => $user->id,
            'rating' => 1,
            'title' => 'Inappropriate content',
            'comment' => 'Spam comment',
            'is_public' => false,
        ]);

        $response = $this->actingAs($admin)->delete(route('admin.reviews.destroy', $review));
        $response->assertRedirect(route('admin.reviews.index'));
        $this->assertSoftDeleted('reviews', ['id' => $review->id]);
    }

    // --- NEWSLETTER SUBSCRIBERS MANAGEMENT ---

    public function test_admin_can_manage_subscribers_and_export_csv(): void
    {
        $admin = $this->makeAdmin();

        $sub1 = Subscriber::create([
            'email' => 'reader1@example.com',
            'is_active' => true,
        ]);

        $sub2 = Subscriber::create([
            'email' => 'reader2@example.com',
            'is_active' => false,
        ]);

        $listResponse = $this->actingAs($admin)->get(route('admin.subscribers.index'));
        $listResponse->assertStatus(200);
        $listResponse->assertSee('reader1@example.com');
        $listResponse->assertSee('reader2@example.com');

        // Toggle subscriber active state
        $this->actingAs($admin)->patch(route('admin.subscribers.toggle-active', $sub1));
        $this->assertFalse($sub1->fresh()->is_active);

        // Export active to CSV
        $exportResponse = $this->actingAs($admin)->get(route('admin.subscribers.export'));
        $exportResponse->assertStatus(200);
        $exportResponse->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('newsletter-subscribers-', $exportResponse->headers->get('content-disposition'));
        $this->assertStringContainsString('.csv', $exportResponse->headers->get('content-disposition'));

        // Delete subscriber
        $delResponse = $this->actingAs($admin)->delete(route('admin.subscribers.destroy', $sub2));
        $delResponse->assertRedirect(route('admin.subscribers.index'));
        $this->assertDatabaseMissing('subscribers', ['id' => $sub2->id]);
    }

    // --- AUTH LOGIN REDIRECTION ---

    public function test_admin_is_redirected_to_admin_panel_on_login(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin_test@heresume.com',
            'password' => bcrypt('password123'),
            'is_admin' => true,
        ]);

        $response = $this->post(route('login'), [
            'email' => 'admin_test@heresume.com',
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
    }

    public function test_regular_user_is_redirected_to_resumes_on_login(): void
    {
        $user = User::factory()->create([
            'email' => 'user_test@heresume.com',
            'password' => bcrypt('password123'),
            'is_admin' => false,
        ]);

        $response = $this->post(route('login'), [
            'email' => 'user_test@heresume.com',
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('resumes.index'));
    }

    // --- BLOG FEATURED IMAGE UPLOAD ---

    public function test_admin_can_upload_featured_image_when_creating_post(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');

        $admin = $this->makeAdmin();
        $file = \Illuminate\Http\UploadedFile::fake()->image('cover.jpg');

        $response = $this->actingAs($admin)->post(route('admin.blog.store'), [
            'title' => 'Article with Cover',
            'category' => 'Resume Tips',
            'content' => '<p>Article with cover image</p>',
            'status' => 'published',
            'featured_image_file' => $file,
        ]);

        $response->assertRedirect(route('admin.blog.index'));

        $post = BlogPost::where('title', 'Article with Cover')->first();
        $this->assertNotNull($post);
        $this->assertNotNull($post->featured_image);
        $this->assertStringStartsWith('storage/blog/', $post->featured_image);

        // Verify storage file exists
        $storedPath = str_replace('storage/', '', $post->featured_image);
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($storedPath);
    }
}

