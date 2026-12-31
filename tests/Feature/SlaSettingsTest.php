<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\User;
use App\Services\SlaPolicyStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SlaSettingsTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/admin/sla/settings';

    private function account(string $role = 'admin'): User
    {
        return User::factory()->create(['role' => $role, 'is_active' => true]);
    }

    private function changes(): array
    {
        $data = app(SlaPolicyStore::class)->current();
        $data['reason'] = 'Test revised response windows';
        $data['targets']['critical'] = [
            'first_response_minutes' => '20',
            'resolution_minutes' => '300',
            'warning_percentage' => '80',
        ];

        return $data;
    }

    public function test_only_active_admins_can_view_and_save(): void
    {
        $this->get(self::URL)->assertRedirect('/login');
        foreach (['requester', 'ict_officer'] as $role) {
            $this->actingAs($this->account($role))->get(self::URL)->assertForbidden();
            $this->put(self::URL, $this->changes())->assertForbidden();
        }
        $admin = $this->account();
        $admin->is_active = false;
        $admin->save();
        $this->actingAs($admin)->put(self::URL, $this->changes())->assertRedirect('/login');
        $this->assertDatabaseCount('sla_policy_versions', 0);
    }

    public function test_invalid_windows_and_unknown_fields_are_rejected(): void
    {
        $bad = $this->changes();
        $bad['targets']['critical']['resolution_minutes'] = '19';
        $bad['targets']['low']['warning_percentage'] = 100;
        $bad['targets']['high']['enabled'] = true;
        $bad['reason'] = '';
        $this->actingAs($this->account())->put(self::URL, $bad)
            ->assertSessionHasErrors(['targets.critical.resolution_minutes', 'targets.low.warning_percentage', 'targets.high', 'reason']);
        $this->assertDatabaseCount('sla_policy_versions', 0);
    }

    public function test_changes_apply_to_new_tickets_only(): void
    {
        $this->freezeSecond();
        $admin = $this->account();
        $data = ['priority'=>'critical', 'category'=>'network', 'description'=>'Offline', 'subject'=>'Outage'];
        $this->actingAs($admin)->post('/tickets', $data)->assertSessionHasNoErrors();
        $old = Ticket::sole();
        $this->put(self::URL, $this->changes())->assertSessionHasNoErrors()->assertRedirect(self::URL);
        $this->post('/tickets', $data)->assertSessionHasNoErrors();
        $new = Ticket::latest('id')->first();
        $this->assertTrue($new->first_response_due_at->eq(now()->addMinutes(20)));
        $this->assertTrue($new->sla_due_at->eq(now()->addMinutes(300)));
        $this->assertSame(80, (int) $new->sla_warning_percent);
        $this->assertTrue($old->fresh()->first_response_due_at->eq(now()->addMinutes(15)));
        $this->assertSame(75, (int) $old->fresh()->sla_warning_percent);
        $this->get('/tickets/'.$new->id)->assertSee('data-warning="80"', false);
        $this->assertDatabaseHas('sla_policy_versions', ['user_id'=>$admin->id, 'reason'=>'Test revised response windows']);
    }

    public function test_stale_and_unchanged_submissions_do_not_replace_settings(): void
    {
        $data = $this->changes();
        $this->actingAs($this->account())->put(self::URL, $data)->assertSessionHasNoErrors();
        $data['targets']['critical']['warning_percentage'] = 90;
        $this->put(self::URL, $data)->assertSessionHasErrors('version');
        $this->put(self::URL, $this->changes())->assertSessionHasErrors('targets');
        $this->assertDatabaseCount('sla_policy_versions', 1);
        $this->assertSame(80, app(SlaPolicyStore::class)->current()['targets']['critical']['warning_percentage']);
    }

    public function test_defaults_can_be_republished_without_erasing_history(): void
    {
        $store = app(SlaPolicyStore::class);
        $this->actingAs($this->account())->get(self::URL)->assertOk();
        $this->put(self::URL, $this->changes())->assertSessionHasNoErrors();
        $this->put(self::URL, [
            'targets'=>$store->defaults(), 'version'=>$store->current()['version'], 'reason'=>'Restore baseline',
        ])->assertSessionHasNoErrors();
        $this->assertEquals($store->defaults(), $store->current()['targets']);
        $this->get(self::URL)->assertSee('Restore baseline')->assertSee('Test revised response windows');
        $this->assertDatabaseCount('sla_policy_versions', 2);
    }
}
