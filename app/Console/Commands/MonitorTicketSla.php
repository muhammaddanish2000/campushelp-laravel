<?php

namespace App\Console\Commands;

use App\Models\Ticket;
use App\Services\TicketEscalationService;
use Illuminate\Console\Command;

class MonitorTicketSla extends Command
{
    protected $signature = 'sla:monitor';

    protected $description =
        'Record missed deadlines and ticket escalations';

    public function handle(
        TicketEscalationService $service
    ): int {

        if (
            ! config('sla.enabled')
            || ! config('sla.monitoring.enabled')
        ) {
            $this->info('SLA monitoring disabled.');

            return self::SUCCESS;
        }

        $count = 0;

        $tickets = Ticket::whereIn(
            'status',
            config('sla.statuses.monitored')
        )
            ->where(function ($query) {
                $query->where('sla_due_at', '<', now())
                    ->orWhere(
                        'first_response_due_at',
                        '<',
                        now()
                    );
            })
            ->select('id')
            ->lazyById(
                config('sla.monitoring.chunk_size')
            );

        foreach ($tickets as $ticket) {
            $count += $service->check($ticket->id);
        }

        $this->info("New escalations: $count");

        return self::SUCCESS;
    }
}
