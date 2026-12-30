<?php

namespace App\Services;

use App\Models\Ticket;
use LogicException;

class SlaService
{
    public function setDeadlines(Ticket $ticket): void
    {
        if ($ticket->exists || ! config('sla.enabled')) {
            return;
        }

        $policy = config("sla.priorities.{$ticket->priority}");

        $response = $policy['first_response_minutes'] ?? null;

        $resolution = $policy['resolution_minutes'] ?? null;

        if (
            ! is_int($response)
            || ! is_int($resolution)
            || $response < 1
            || $resolution < $response
        ) {
            throw new LogicException(
                'Invalid SLA targets for ticket priority.'
            );
        }

        $start = now()->toImmutable()->startOfSecond();

        if (config('sla.calculation.mode') === 'mixed'
            && in_array($ticket->priority, config('sla.calculation.business_priorities'), true)) {
            $calendar = app(BusinessCalendar::class);
            $ticket->first_response_due_at = $calendar->add($start, $response);
            $ticket->sla_due_at = $calendar->add($start, $resolution);

            return;
        }

        $ticket->first_response_due_at =
            $start->addMinutes($response);

        $ticket->sla_due_at =
            $start->addMinutes($resolution);
    }
}
