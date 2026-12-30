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
}
