<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TicketController extends Controller
{
    private const NEXT = [
        'new' => ['in_progress'],
        'in_progress' => ['pending', 'resolved'],
        'pending' => ['in_progress', 'resolved'],
        'resolved' => ['reopened', 'closed'],
        'reopened' => ['in_progress'],
        'closed' => [],
    ];

    public function index(Request $request): View
    {
        $user = $request->user();
        $tickets = Ticket::query();

        if (! $user->isAdmin()) {
            $tickets->where(function ($query) use ($user) {
                $query->where('requester_id', $user->id);
                if ($user->isIctOfficer()) {
                    $query->orWhere('assigned_to', $user->id);
                }
            });
        }

        return view('tickets.index', [
            'tickets' => $tickets->latest('id')->paginate(15),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'subject' => [
                'required',
                'string',
                'max:160',
            ],
    
            'description' => [
                'required',
                'string',
                'max:5000',
            ],
    
            'category' => [
                'required',
                Rule::in(Ticket::CATEGORIES),
            ],
    
            'priority' => [
                'required',
                Rule::in(Ticket::PRIORITIES),
            ],
        ]);
    
        $ticket = DB::transaction(function () use ($data, $request) {
    
            $ticket = new Ticket($data);
    
            $ticket->requester_id = $request->user()->id;
    
            $ticket->status = Ticket::STATUS_NEW;
    
            app(\App\Services\SlaService::class)
                ->setDeadlines($ticket);
    
            $ticket->save();
    
            $ticket->ticket_no = sprintf(
                'CH-%06d',
                $ticket->id
            );
    
            $ticket->save();
    
            $this->audit(
                $ticket,
                ActivityLog::TICKET_CREATED
            );
    
            return $ticket;
        });
    
        return to_route('tickets.show', $ticket)
            ->with('success', 'Ticket submitted.');
    }

    public function show(Ticket $ticket): View
    {
        Gate::authorize('view', $ticket);
        $manage = Gate::allows('manage', $ticket);
        $comments = $ticket->comments()->with('user:id,name');

        if (! $manage) {
            $comments->publicComments();
        }

        return view('tickets.show', [
            'ticket' => $ticket,
            'comments' => $comments->oldest('id')->get(),
            'manage' => $manage,
            'next' => $manage ? (self::NEXT[$ticket->status] ?? []) : [],
            'officers' => Gate::allows('assign', $ticket)
                ? User::where('role', User::ROLE_ICT_OFFICER)
                    ->where('is_active', true)->orderBy('name')->get(['id', 'name'])
                : collect(),
        ]);
    }

    public function assign(Request $request, Ticket $ticket): RedirectResponse
    {
        DB::transaction(function () use ($request, $ticket) {
            $current = Ticket::lockForUpdate()->findOrFail($ticket->id);
            Gate::authorize('assign', $current);
            $data = $request->validate([
                'assigned_to' => [
                    'required', 'integer',
                    Rule::exists('users', 'id')->where('role', User::ROLE_ICT_OFFICER)
                        ->where('is_active', true),
                ],
            ]);

            $previous = $current->assigned_to;
            $current->assigned_to = (int) $data['assigned_to'];
            $current->save();
            $this->audit($current, ActivityLog::TICKET_ASSIGNED, [
                'from' => $previous, 'to' => $current->assigned_to,
            ]);
        });

        return to_route('tickets.show', $ticket)->with('success', 'Officer assigned.');
    }

    public function status(Request $request, Ticket $ticket): RedirectResponse
    {
        DB::transaction(function () use ($request, $ticket) {
            $current = Ticket::lockForUpdate()->findOrFail($ticket->id);
            Gate::authorize('manage', $current);
            $from = $current->status;
            $data = $request->validate([
                'status' => ['required', 'string', Rule::in(self::NEXT[$from] ?? [])],
            ]);

            $current->status = $data['status'];
            if ($current->isResolved()) {
                $current->resolved_at = now();
            } elseif ($current->isClosed()) {
                $current->closed_at = now();
            } elseif ($current->status === Ticket::STATUS_REOPENED) {
                $current->resolved_at = null;
            }
            $current->save();
            $action = match ($current->status) {
                'resolved' => ActivityLog::TICKET_RESOLVED,
                'reopened' => ActivityLog::TICKET_REOPENED,
                default => ActivityLog::STATUS_UPDATED,
            };
            $this->audit($current, $action, ['from' => $from, 'to' => $current->status]);
        });

        return to_route('tickets.show', $ticket)->with('success', 'Status updated.');
    }

    public function comment(Request $request, Ticket $ticket): RedirectResponse
    {
        DB::transaction(function () use ($request, $ticket) {
            $current = Ticket::lockForUpdate()->findOrFail($ticket->id);
            Gate::authorize('view', $current);
            abort_if($current->isClosed(), 403);
            $data = $request->validate([
                'body' => ['required', 'string', 'max:5000'],
                'is_internal' => ['sometimes', 'boolean'],
            ]);

            $internal = $request->boolean('is_internal');
            if ($internal) {
                Gate::authorize('manage', $current);
            }

            $comment = $current->comments()->make(['body' => $data['body']]);
            $comment->user_id = $request->user()->id;
            $comment->is_internal = $internal;
            $comment->save();

            if (! $internal && Gate::allows('manage', $current)
                && $current->requester_id !== $comment->user_id && ! $current->first_response_at) {
                $current->first_response_at = now();
                $current->save();
            }

            $this->audit($current, $internal
                ? ActivityLog::INTERNAL_NOTE_ADDED : ActivityLog::COMMENT_ADDED);
        });

        return to_route('tickets.show', $ticket)->with('success', 'Comment saved.');
    }

    private function audit(Ticket $ticket, string $action, array $metadata = []): void
    {
        ActivityLog::create([
            'user_id' => auth()->id(),
            'ticket_id' => $ticket->id,
            'action' => $action,
            'metadata' => $metadata,
        ]);
    }
}
