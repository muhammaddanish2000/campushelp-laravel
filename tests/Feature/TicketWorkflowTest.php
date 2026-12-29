<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function account(string $role = 'requester', bool $active = true): User
    {
        return User::factory()->create(['role' => $role, 'is_active' => $active]);
    }

    private function submit(User $owner): Ticket
    {
        $response = $this->actingAs($owner)->post('/tickets', [
            'subject' => 'Library Wi-Fi issue',
            'description' => 'Unable to connect on level 3.',
            'category' => 'network',
            'priority' => 'high',
            'status' => 'closed',
            'requester_id' => 9999,
            'assigned_to' => 9999,
        ]);

        $ticket = Ticket::sole();
        $response->assertRedirect(route('tickets.show', $ticket));

        return $ticket;
    }

    public function test_submission_protects_fields_sets_deadline_and_logs_creation(): void
    {
        $this->freezeSecond();
        $owner = $this->account();
        $t = $this->submit($owner);
        $this->assertSame($owner->id, $t->requester_id);
        $this->assertNull($t->assigned_to);
        $this->assertSame('new', $t->status);
        $this->assertSame(sprintf('CH-%06d', $t->id), $t->ticket_no);
        $this->assertTrue($t->sla_due_at->equalTo(now()->addHours(24)));
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'ticket_created', 'ticket_id' => $t->id, 'user_id' => $owner->id,
        ]);
        $this->get('/dashboard')->assertOk()->assertSee(route('tickets.index'));
        $this->get('/tickets')->assertOk()->assertSee($t->subject);
        $this->get("/tickets/$t->id")->assertOk()->assertSee($t->description);
    }

    public function test_guest_and_disabled_accounts_are_blocked(): void
    {
        $this->get('/tickets')->assertRedirect('/login');
        $this->actingAs($this->account('admin', false))->get('/tickets')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_bad_input_does_not_create_a_ticket(): void
    {
        $this->actingAs($this->account())->post('/tickets', [
            'priority' => 'emergency', 'category' => 'invalid',
        ])->assertSessionHasErrors(['subject', 'description', 'priority', 'category']);
        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_unrelated_users_cannot_read_or_change_a_ticket(): void
    {
        $t = $this->submit($this->account());
        foreach ([$this->account(), $this->account('ict_officer')] as $stranger) {
            $this->actingAs($stranger)->get('/tickets')->assertOk()->assertDontSee($t->subject);
            $this->get("/tickets/$t->id")->assertForbidden();
            $this->post("/tickets/$t->id/comments", ['body' => 'Hi'])->assertForbidden();
            $this->patch("/tickets/$t->id/status", ['status' => 'in_progress'])->assertForbidden();
        }
    }

    public function test_only_admin_can_assign_an_active_officer(): void
    {
        $owner = $this->account();
        $t = $this->submit($owner);
        $officer = $this->account('ict_officer');
        $url = "/tickets/$t->id/assign";
        $this->patch($url, ['assigned_to' => $officer->id])->assertForbidden();
        $this->actingAs($this->account('admin'))->get("/tickets/$t->id")->assertOk()->assertSee($officer->name);
        foreach ([$owner, $this->account('ict_officer', false)] as $invalid) {
            $this->patch($url, ['assigned_to' => $invalid->id])->assertSessionHasErrors('assigned_to');
        }
        $this->patch($url, ['assigned_to' => $officer->id])->assertRedirect();
        $this->actingAs($officer)->get('/tickets')->assertSee($t->subject);
        $this->patch($url, ['assigned_to' => $officer->id])->assertForbidden();
    }

    public function test_internal_notes_are_hidden_and_public_replies_are_visible(): void
    {
        $owner = $this->account();
        $t = $this->submit($owner);
        $officer = $this->account('ict_officer');
        $url = "/tickets/$t->id";
        $note = ['is_internal' => 1, 'body' => 'Private diagnostic note'];
        $this->post("$url/comments", $note)->assertForbidden();
        $this->actingAs($this->account('admin'))->patch("$url/assign", ['assigned_to' => $officer->id]);
        $this->actingAs($officer)->post("$url/comments", $note)->assertRedirect();
        $this->assertNull($t->fresh()->first_response_at);
        $this->get($url)->assertOk()->assertSee($note['body']);
        $this->post("$url/comments", ['body' => 'Please reconnect'])->assertRedirect();
        $this->assertNotNull($t->fresh()->first_response_at);
        $this->actingAs($owner)->get($url)->assertOk()
            ->assertSee('Please reconnect')->assertDontSee($note['body']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'internal_note_added']);
    }

    public function test_status_rules_reopening_and_closure(): void
    {
        $t = $this->submit($this->account());
        $url = "/tickets/$t->id/status";
        $this->patch($url, ['status' => 'in_progress'])->assertForbidden();
        $this->actingAs($this->account('admin'))->patch($url, ['status' => 'closed'])
            ->assertSessionHasErrors('status');
        foreach (['in_progress', 'pending', 'resolved', 'reopened', 'in_progress', 'resolved', 'closed'] as $status) {
            $this->patch($url, compact('status'))->assertRedirect();
            $this->assertSame($status, $t->refresh()->status);
            if ($status === 'reopened') {
                $this->assertNull($t->resolved_at);
            }
        }
        $this->assertNotNull($t->closed_at);
        $this->post("/tickets/$t->id/comments", ['body' => 'Late reply'])->assertForbidden();
    }
}
