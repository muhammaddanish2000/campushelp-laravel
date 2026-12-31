<?php

namespace App\Services;

use App\Models\Ticket;
use Illuminate\Support\Facades\DB;

class TicketEscalationService
{
    public function check(int $id): int
    {
        return DB::transaction(function () use ($id) {

            $ticket = Ticket::lockForUpdate()->find($id);

            if (
                ! $ticket ||
                ! in_array(
                    $ticket->status,
                    config('sla.statuses.monitored'),
                    true
                )
            ) {
                return 0;
            }

            $now = now()->startOfSecond();

            $reply = $ticket->first_response_due_at;

            $due = $ticket->sla_due_at;

            /*
            |--------------------------------------------------------------------------
            | First Response SLA Monitoring
            |--------------------------------------------------------------------------
            */

            if (
                config('sla.monitoring.track_first_response')
                && $reply
                && $now->gt($reply)
                && ! $ticket->first_response_breached_at
                && (
                    ! $ticket->first_response_at
                    || $ticket->first_response_at->gt($reply)
                )
            ) {
                $ticket->first_response_breached_at = $reply;
            }

            /*
            |--------------------------------------------------------------------------
            | Resolution SLA Monitoring
            |--------------------------------------------------------------------------
            */

            $late = config('sla.monitoring.track_resolution')
                && $due
                && $now->gt($due);

            if (
                $late
                && ! $ticket->resolution_breached_at
            ) {
                $ticket->resolution_breached_at = $due;
            }

            /*
            |--------------------------------------------------------------------------
            | Save SLA Breach Information
            |--------------------------------------------------------------------------
            */

            if ($ticket->isDirty()) {
                $ticket->save();
            }

            /*
            |--------------------------------------------------------------------------
            | Validate Escalation Eligibility
            |--------------------------------------------------------------------------
            */

            if (
                ! $late
                || ! config('sla.escalation.enabled')
            ) {
                return 0;
            }

            /*
            |--------------------------------------------------------------------------
            | Process Escalation Levels
            |--------------------------------------------------------------------------
            */

            $count = 0;

            foreach (
                config('sla.escalation.levels')
                as $level => $rule
            ) {
                if (
                    $now->lt(
                        $due->copy()->addMinutes(
                            $rule['delay_minutes']
                        )
                    )
                ) {
                    continue;
                }

                $entry = $ticket->escalations()->firstOrCreate(
                    [
                        'level' => $level,
                    ],
                    [
                        'escalated_at' => $now,
                    ]
                );

                $count += (int) $entry->wasRecentlyCreated;
            }

            return $count;

        }, 3);
    }
}
