<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\User;
use App\Services\BusinessCalendar;
use App\Services\SlaService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BusinessCalendarTest extends TestCase
{
    use RefreshDatabase;

    private function account(string $role): User
    {
        return User::factory()->create(['role' => $role, 'is_active' => true]);
    }

    public function test_opening_closing_and_weekend_boundaries(): void
    {
        $calendar = app(BusinessCalendar::class);
        foreach ([
            ['2027-01-08 07:00:00', 60, '2027-01-08 09:00:00'],
            ['2027-01-08 16:00:00', 60, '2027-01-08 17:00:00'],
            ['2027-01-08 17:00:00', 60, '2027-01-11 09:00:00'],
            ['2027-01-08 16:59:30', 1, '2027-01-11 08:00:30'],
            ['2027-01-09 12:00:00', 480, '2027-01-11 16:00:00'],
        ] as [$time, $minutes, $expected]) {
            $start = CarbonImmutable::parse($time, 'Asia/Kuala_Lumpur');
            $this->assertSame($expected, $calendar->add($start, $minutes)->toDateTimeString());
        }
    }

    public function test_new_medium_ticket_skips_observed_holiday_and_keeps_saved_deadline(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-01-08 08:00:00 UTC'));
        DB::table('sla_holidays')->insert(['closed_on'=>'2027-01-11','name'=>'Demo','replacement'=>true]);
        $this->actingAs($this->account('requester'))->post('/tickets', [
            'subject'=>'Printer','description'=>'Paper jam','priority'=>'medium','category'=>'hardware',
        ])->assertSessionHasNoErrors();
        $t = Ticket::sole();
        $this->assertSame('2027-01-12 03:00:00', $t->first_response_due_at->utc()->toDateTimeString());
        $this->assertSame('2027-01-19 02:00:00', $t->sla_due_at->utc()->toDateTimeString());
        DB::table('sla_holidays')->delete();
        app(SlaService::class)->setDeadlines($t);
        $this->assertTrue($t->sla_due_at->eq($t->fresh()->sla_due_at));
    }

    public function test_weekend_priority_rules(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-01-09 02:00:00 UTC'));
        foreach (['critical'=>'2027-01-09 02:15','high'=>'2027-01-09 03:00','low'=>'2027-01-11 08:00'] as $priority=>$expected) {
            $t = new Ticket(['priority'=>$priority]);
            app(SlaService::class)->setDeadlines($t);
            $this->assertSame($expected, $t->first_response_due_at->utc()->format('Y-m-d H:i'));
        }
    }

    public function test_calendar_is_admin_only(): void
    {
        $this->get('/admin/calendar')->assertRedirect('/login');
        foreach (['requester','ict_officer'] as $role) {
            $this->actingAs($this->account($role))->get('/admin/calendar')->assertForbidden();
            $this->post('/admin/calendar')->assertForbidden();
            $this->delete('/admin/calendar/1')->assertForbidden();
        }
    }

    public function test_admin_manages_unique_dates(): void
    {
        $this->actingAs($this->account('admin'))->get('/admin/calendar')->assertOk();
        $data = ['closed_on'=>'2027-01-11','name'=>'Demo holiday','replacement'=>1];
        $this->post('/admin/calendar', $data)->assertRedirect('/admin/calendar');
        $this->post('/admin/calendar', $data)->assertSessionHasErrors('closed_on');
        $this->assertDatabaseCount('sla_holidays', 1);
        $this->delete('/admin/calendar/'.DB::table('sla_holidays')->value('id'))->assertRedirect('/admin/calendar');
        $this->assertDatabaseCount('sla_holidays', 0);
    }
}
