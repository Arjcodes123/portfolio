<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Pages\Funnels;
use App\Filament\Resources\Leads\LeadResource;
use App\Filament\Resources\Leads\Pages\ListLeads;
use App\Models\AnalyticsEvent;
use App\Models\Lead;
use App\Models\User;
use App\Support\FunnelReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LeadTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => UserRole::Admin])->save();

        return $user;
    }

    public function test_an_enquiry_is_kept_with_where_it_came_from(): void
    {
        $this->post('/lead', ['kind' => 'enquiry', 'name' => 'A', 'phone' => '0300 1234567', 'service' => 'seo', 'message' => 'Hello there',
            'page' => '/contact.html', 'source' => 'LinkedIn<script>'])->assertRedirect('/thanks?kind=enquiry');

        $lead = Lead::query()->sole();
        $this->assertSame('new', $lead->status);
        $this->assertSame('linkedinscript', $lead->source);
        $this->assertNull($lead->consent_at);
        $this->get('/thanks?kind=enquiry')->assertOk()->assertSee('Thank you');
    }

    public function test_robots_and_empty_forms_are_refused(): void
    {
        $this->post('/lead', ['kind' => 'enquiry', 'email' => 'a@example.com', 'message' => 'x', 'website' => 'spam'])->assertStatus(422);
        $this->post('/lead', ['kind' => 'enquiry', 'message' => 'no way to reply'])->assertStatus(422);
        $this->post('/lead', ['kind' => 'updates', 'email' => 'a@example.com'])->assertStatus(422);
        $this->assertSame(0, Lead::query()->count());
    }

    public function test_signing_up_twice_keeps_one_row(): void
    {
        $data = ['kind' => 'updates', 'email' => 'A@example.com', 'consent' => '1'];
        $this->post('/lead', $data);
        $this->post('/lead', $data);

        $this->assertSame(1, Lead::query()->count());
        $this->assertNotNull(Lead::query()->sole()->consent_at);
    }

    public function test_funnels_count_each_step_and_group_by_source(): void
    {
        $this->withHeaders(['User-Agent' => 'Mozilla/5.0 (iPhone) Mobile Safari'])
            ->postJson('/a/e', ['name' => 'page_view', 'path' => '/slipwind.html', 'source' => 'WhatsApp']);
        $this->withHeaders(['User-Agent' => 'Mozilla/5.0 (iPhone) Mobile Safari'])
            ->postJson('/a/e', ['name' => 'game', 'path' => '/play/slipwind/index.html', 'detail' => 'race:coast']);
        Lead::create(['kind' => 'enquiry', 'status' => 'won', 'value' => 50000, 'source' => 'whatsapp']);

        $report = new FunnelReport(30);
        $this->assertSame('whatsapp', AnalyticsEvent::query()->where('name', 'page_view')->value('source'));
        $this->assertSame(1, $report->game()[0]['count']);
        $this->assertSame(1, $report->game()[2]['count']);
        $this->assertSame(50000, $report->money()['won']);
        $this->assertSame(1, $report->sources()->firstWhere('source', 'whatsapp')['won']);
    }

    public function test_only_an_admin_opens_leads_and_funnels(): void
    {
        $this->get('/admin/leads')->assertRedirect();

        $this->actingAs($this->admin());
        Lead::create(['kind' => 'enquiry', 'name' => 'Someone', 'phone' => '03001234567', 'email' => 'a@example.com']);
        Livewire::test(ListLeads::class)->assertOk()->assertSee('Someone')->callAction('export')->assertFileDownloaded();
        Livewire::test(Funnels::class)->assertOk()->assertSee('Client work');
        $this->get('/admin')->assertOk()->assertSee('New leads');
    }

    public function test_numbers_and_spreadsheet_cells_are_made_safe(): void
    {
        $this->assertSame('923001234567', LeadResource::international('0300-123 4567'));
        $this->assertSame("'=1+1", ListLeads::safeCell('=1+1'));
    }
}
