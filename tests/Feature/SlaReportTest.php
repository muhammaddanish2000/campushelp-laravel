<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SlaReportTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role, 'is_active' => true]);
    }

    public function test_only_admins_can_access_the_report(): void
    {
        $this->get('/admin/sla')->assertRedirect('/login');
        foreach (['requester', 'ict_officer'] as $role) {
            $this->actingAs($this->user($role))->get('/admin/sla')->assertForbidden();
        }
        $this->actingAs($this->user('admin'))->get('/admin/sla?month=2026-12')
            ->assertOk()->assertSee('No tickets opened')->assertDontSee('100.0%');
        $this->get('/admin/sla?month=2026-13')->assertStatus(422);
    }

    public function test_month_boundary_and_separate_compliance_rates(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-12-02 12:00:00 UTC'));
        $owner = $this->user('requester');
        foreach (['met','missed','pending','excluded','previous'] as $case) {
            $t = new Ticket(['subject'=>'Library', 'description'=>'Wi-Fi issue', 'priority'=>'high', 'category'=>'network']);
            $t->requester_id = $owner->id;
            $t->created_at = $case === 'previous' ? '2026-11-30 15:59:59' : '2026-11-30 16:00:00';
            $t->status = $case === 'met' ? 'resolved' : 'new';
            if ($case !== 'excluded') {
                $t->first_response_due_at = now()->subHour();
                $t->sla_due_at = $case === 'pending' ? now()->addHour() : now()->subMinute();
            }
            if ($case === 'met') {
                $t->first_response_at = $t->first_response_due_at;
                $t->resolved_at = $t->sla_due_at;
            }
            $t->save();
            if ($case === 'missed') {
                foreach ([1,2] as $level) {
                    $t->escalations()->create(['level'=>$level, 'escalated_at'=>now()]);
                }
            }
        }
        $r = $this->actingAs($this->user('admin'))->get('/admin/sla?month=2026-12');
        $r->assertOk()->assertSee('33.3%')->assertSee('50.0%');
        $all = $r->viewData('stats')['all'];
        $this->assertSame(4, $all['total']);
        $this->assertSame(1, $all['escalated']);
        $this->assertSame(['met'=>1,'missed'=>1,'pending'=>1,'excluded'=>1], $all['resolution']);
    }
}
