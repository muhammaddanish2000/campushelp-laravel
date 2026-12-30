<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SlaManagementTest extends TestCase
{
    use RefreshDatabase;

    private function submit(): Ticket
    {
        $user = User::factory()->create([
            'role' => 'requester',
            'is_active' => true,
        ]);

        $this->actingAs($user)->post('/tickets', [
            'subject' => 'Campus network outage',
            'description' => 'No connectivity in the library.',
            'category' => 'network',
            'priority' => 'critical',
        ])->assertSessionHasNoErrors();

        return Ticket::sole();
    }

    public function test_submission_uses_configured_deadlines(): void
    {
        $this->freezeSecond();

        config([
            'sla.priorities.critical.first_response_minutes' => 12,
        ]);

        $ticket = $this->submit();

        $this->assertTrue(
            $ticket->first_response_due_at->equalTo(
                now()->addMinutes(12)
            )
        );

        $this->assertTrue(
            $ticket->sla_due_at->equalTo(
                now()->addHours(4)
            )
        );
    }

    public function test_disabled_sla_leaves_deadlines_empty(): void
    {
        config([
            'sla.enabled' => false,
        ]);

        $ticket = $this->submit();

        $this->assertNull(
            $ticket->first_response_due_at
        );

        $this->assertNull(
            $ticket->sla_due_at
        );
    }

    public function test_escalation_belongs_to_its_ticket(): void
    {
        $ticket = $this->submit();

        $ticket->escalations()->create([
            'level' => 1,
            'escalated_at' => now(),
        ]);

        $entry = $ticket->escalations()->sole();

        $this->assertTrue(
            $entry->ticket->is($ticket)
        );

        $this->assertSame(
            1,
            $entry->level
        );
    }

        /*
    |--------------------------------------------------------------------------
    | Test Automatic SLA Monitoring and Escalation
    |--------------------------------------------------------------------------
    */

    public function test_monitor_records_each_level_once(): void
    {
        $this->freezeSecond();

        $ticket = $this->submit();

        $checkpoints = [
            15 => 0,
            16 => 0,
            240 => 0,
            241 => 1,
            300 => 2,
            480 => 3,
            481 => 3,
        ];

        foreach ($checkpoints as $minutes => $count) {

            $this->travelTo(
                $ticket->created_at
                    ->copy()
                    ->addMinutes($minutes)
            );

            $this->artisan('sla:monitor')
                ->assertSuccessful();

            $this->assertSame(
                $count,
                $ticket->escalations()->count()
            );

            $this->assertSame(
                $minutes > 15,
                $ticket->fresh()
                    ->first_response_breached_at !== null
            );
        }

        $this->assertTrue(
            $ticket->fresh()
                ->resolution_breached_at
                ->equalTo($ticket->sla_due_at)
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Test Closed Ticket Exclusion
    |--------------------------------------------------------------------------
    */

    public function test_monitor_skips_closed_tickets(): void
    {
        $ticket = $this->submit();

        $ticket->status = 'closed';

        $ticket->save();

        $this->travel(10)->hours();

        $this->artisan('sla:monitor')
            ->assertSuccessful();

        $this->assertDatabaseCount(
            'ticket_escalations',
            0
        );
    }
}
