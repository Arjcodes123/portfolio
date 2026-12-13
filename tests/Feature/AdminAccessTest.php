<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_users_without_a_role_cannot_open_the_admin_panel(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
    }

    public function test_admins_can_open_the_admin_panel(): void
    {
        $admin = User::factory()->create()->forceFill(['role' => UserRole::Admin]);
        $admin->save();

        $this->actingAs($admin)->get('/admin')->assertOk();
    }

    public function test_role_cannot_be_mass_assigned(): void
    {
        $user = User::create(['name' => 'X', 'email' => 'x@example.com', 'password' => 'secret-pass', 'role' => 'admin']);

        $this->assertNull($user->fresh()->role);
    }
}
