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

        $start = now()->toImmutable();

        $ticket->first_response_due_at =
            $start->addMinutes($response);

        $ticket->sla_due_at =
            $start->addMinutes($resolution);
    }
}
