<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Auth\Login;
use App\Models\Post;
use App\Models\User;
use App\Support\Installer;
use App\Support\SitePages;
use Filament\Auth\Notifications\ResetPassword;
use Filament\Auth\Pages\PasswordReset\RequestPasswordReset;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class SiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        SitePages::forget();
    }

    public function test_every_portfolio_page_is_served_at_a_clean_address_and_the_old_one_redirects_with_the_tracker(): void
    {
        $this->get('/')->assertOk()->assertSee('I build websites', false)->assertSee('/js/track.js', false);

        foreach (SitePages::PAGES as $name) {
            if ($name !== 'index') {
                $this->get('/'.$name)->assertOk()->assertSee('/js/track.js', false)->assertDontSee('.html"', false);
                $this->get('/'.$name.'.html?utm_source=x&a=b')->assertStatus(301)->assertRedirect('/'.$name.'?utm_source=x&a=b');
            }
        }

        $this->get('/index.html')->assertRedirect('/');
    }

    public function test_unknown_addresses_show_the_site_404_page(): void
    {
        $this->get('/nothing-here')->assertNotFound()->assertSee('Page not found', false);
        $this->get('/secret.html')->assertNotFound();
    }

    public function test_the_blog_link_appears_only_once_a_post_is_live(): void
    {
        $this->get('/')->assertDontSee('href="/blog"', false);

        Post::factory()->draft()->create();
        SitePages::forget();
        $this->get('/')->assertDontSee('href="/blog"', false);

        Post::factory()->create(['title' => 'Hello world', 'slug' => 'hello-world', 'published_at' => now()->subHour()]);
        SitePages::forget();
        $this->get('/')->assertSee('href="/blog"', false);
    }

    public function test_live_posts_are_listed_and_shown_but_drafts_and_scheduled_posts_are_not(): void
    {
        $live = Post::factory()->create(['title' => 'Live one', 'slug' => 'live-one', 'published_at' => now()->subDay(), 'body' => '<p>Hi</p><script>alert(1)</script>']);
        Post::factory()->draft()->create(['title' => 'Draft one', 'slug' => 'draft-one']);
        Post::factory()->create(['title' => 'Later one', 'slug' => 'later-one', 'published_at' => now()->addDay()]);

        $this->get('/blog')->assertOk()->assertSee('Live one')->assertDontSee('Draft one')->assertDontSee('Later one');
        $this->get('/blog/live-one')->assertOk()->assertSee('Live one')->assertSee('BlogPosting', false)->assertDontSee('alert(1)', false);
        $this->get('/blog/draft-one')->assertNotFound();
        $this->get('/blog/later-one')->assertNotFound();

        $this->get('/sitemap.xml')->assertOk()->assertSee($live->url(), false)->assertSee(url('/work').'<', false)->assertDontSee('draft-one');
    }

    public function test_the_installer_creates_the_admin_once_with_a_password_nobody_knows(): void
    {
        Installer::ensureAdmin();
        Installer::ensureAdmin();

        $admin = User::query()->sole();
        $this->assertSame('ARJcookie', $admin->username);
        $this->assertSame('arj@arjcodes.com', $admin->email);
        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertFalse(Hash::check('password', $admin->password));
    }

    public function test_the_admin_can_log_in_with_the_username_or_the_email(): void
    {
        $admin = User::factory()->create(['username' => 'ARJcookie', 'email' => 'arj@arjcodes.com', 'password' => 'a-long-test-password']);
        $admin->forceFill(['role' => UserRole::Admin])->save();

        Livewire::test(Login::class)
            ->fillForm(['email' => 'arjcookie', 'password' => 'a-long-test-password'])
            ->call('authenticate')
            ->assertHasNoFormErrors();
        $this->assertAuthenticatedAs($admin);

        auth()->logout();

        Livewire::test(Login::class)
            ->fillForm(['email' => 'arj@arjcodes.com', 'password' => 'wrong-password-here'])
            ->call('authenticate')
            ->assertHasFormErrors(['email']);
        $this->assertGuest();
    }

    public function test_forgot_password_sends_a_reset_link_to_the_admin(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['email' => 'arj@arjcodes.com']);
        $admin->forceFill(['role' => UserRole::Admin])->save();

        Livewire::test(RequestPasswordReset::class)
            ->fillForm(['email' => 'arj@arjcodes.com'])
            ->call('request')
            ->assertHasNoFormErrors();

        Notification::assertSentTo($admin, ResetPassword::class);
    }

    public function test_the_admin_dashboard_blog_editor_and_profile_open(): void
    {
        $admin = User::factory()->create(['username' => 'ARJcookie']);
        $admin->forceFill(['role' => UserRole::Admin])->save();
        $post = Post::factory()->create();

        $this->actingAs($admin);
        $this->get('/admin')->assertOk()->assertSee('Visitors today')->assertSee('Blog posts');
        $this->get('/admin/posts')->assertOk()->assertSee($post->title);
        $this->get('/admin/posts/create')->assertOk();
        $this->get('/admin/posts/'.$post->getKey().'/edit')->assertOk();
        $this->get('/admin/profile')->assertOk()->assertSee('Username');
        $this->get('/admin/users')->assertOk();
    }
}
