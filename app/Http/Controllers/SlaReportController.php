<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SlaReportController extends Controller
{
    public function __invoke(Request $request): View
    {
        $zone = config('sla.timezone', 'Asia/Kuala_Lumpur');
        $now = CarbonImmutable::now()->startOfSecond();
        $month = $request->query('month', $now->setTimezone($zone)->format('Y-m'));
        abort_unless(is_string($month) && preg_match('/^[1-9]\d{3}-(0[1-9]|1[0-2])$/D', $month), 422);

        $start = CarbonImmutable::parse($month.'-01 00:00:00', $zone);
        $tickets = Ticket::where('created_at', '>=', $start->setTimezone(config('app.timezone')))
            ->where('created_at', '<', $start->addMonth()->setTimezone(config('app.timezone')))
            ->withCount('escalations')->lazyById(250);

        $empty = array_fill_keys(['met', 'missed', 'pending', 'excluded'], 0);
        $stats = [];
        foreach (['all', ...Ticket::PRIORITIES] as $key) {
            $stats[$key] = ['total' => 0, 'escalated' => 0, 'response' => $empty, 'resolution' => $empty];
        }

        foreach ($tickets as $ticket) {
            $done = $ticket->isResolved() || $ticket->isClosed();
            $end = $done ? ($ticket->resolved_at ?? $ticket->closed_at) : null;
            $response = $this->result($ticket->first_response_due_at, $ticket->first_response_at,
                $ticket->first_response_breached_at, $done, $now);
            $resolution = $this->result($ticket->sla_due_at, $end,
                $ticket->resolution_breached_at, $done, $now);

            foreach (['all', $ticket->priority] as $key) {
                $stats[$key]['total']++;
                $stats[$key]['escalated'] += (int) ($ticket->escalations_count > 0);
                $stats[$key]['response'][$response]++;
                $stats[$key]['resolution'][$resolution]++;
            }
        }

        return view('tickets.report', compact('stats', 'month', 'zone', 'now'));
    }

    private function result($due, $actual, $breach, bool $done, CarbonImmutable $now): string
    {
        return match (true) {
            ! $due => 'excluded',
            (bool) $breach => 'missed',
            (bool) $actual => $actual->lte($due) ? 'met' : 'missed',
            $done => 'missed',
            $now->gt($due) => 'missed',
            default => 'pending',
        };
    }
}
