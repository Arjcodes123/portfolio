<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Support\GeoCountry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GeoDatabaseReminderTest extends TestCase
{
    use RefreshDatabase;

    private string $file;

    protected function setUp(): void
    {
        parent::setUp();
        $this->file = tempnam(sys_get_temp_dir(), 'geo');
        GeoCountry::$pathOverride = $this->file;
    }

    protected function tearDown(): void
    {
        GeoCountry::$pathOverride = null;
        @unlink($this->file);
        parent::tearDown();
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => UserRole::Admin])->save();

        return $user;
    }

    private function fileAge(int $days): void
    {
        touch($this->file, time() - $days * 86400 - 3600);
    }

    public function test_the_reminder_starts_a_week_before_the_database_goes_stale(): void
    {
        $this->fileAge(22);
        $this->assertSame(8, GeoCountry::daysLeft());
        $this->assertFalse(GeoCountry::isUpdateDue());

        $this->fileAge(23);
        $this->assertSame(7, GeoCountry::daysLeft());
        $this->assertTrue(GeoCountry::isUpdateDue());
    }

    public function test_the_dashboard_shows_the_days_left_and_an_update_button_when_an_update_is_due(): void
    {
        $this->fileAge(25);

        $this->actingAs($this->admin())->get('/admin')->assertOk()
            ->assertSee('needs a refresh in 5 days')
            ->assertSee('Update the country file now');
    }

    public function test_an_overdue_database_says_how_many_days_late_it_is(): void
    {
        $this->fileAge(34);

        $this->actingAs($this->admin())->get('/admin/analytics')->assertOk()->assertSee('4 days out of date');
    }

    public function test_a_missing_database_is_reported(): void
    {
        unlink($this->file);

        $this->actingAs($this->admin())->get('/admin')->assertOk()->assertSee('The visitor country file is not installed yet');
    }

    public function test_nothing_shows_while_the_database_is_fresh(): void
    {
        $this->fileAge(3);

        $this->actingAs($this->admin())->get('/admin')->assertOk()->assertDontSee('Update the country file now');
    }

    public function test_updating_the_file_makes_the_reminder_disappear(): void
    {
        $this->fileAge(29);
        $this->actingAs($this->admin())->get('/admin')->assertSee('Update the country file now');

        touch($this->file);

        $this->actingAs($this->admin())->get('/admin')->assertDontSee('Update the country file now');
    }
}
