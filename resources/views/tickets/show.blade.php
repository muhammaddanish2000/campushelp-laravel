@extends('tickets.layout')
@section('title', $ticket->ticket_no)
@section('content')
<h1>{{ $ticket->ticket_no }} · {{ $ticket->subject }}</h1>
<div class="columns">
    <article>
        <h2>Request from {{ $ticket->requester->name }}</h2>
        <p class="prose">{{ $ticket->description }}</p>
        <hr>
        <h2>Conversation</h2>
        @forelse ($comments as $comment)
            <div class="entry {{ $comment->is_internal ? 'note' : '' }}">
                <strong>{{ $comment->user->name }}</strong>
                <small>{{ $comment->type_label }} · {{ $comment->created_at->timezone('Asia/Kuala_Lumpur')->format('d M Y, H:i') }} MYT</small>
                <p class="prose">{{ $comment->body }}</p>
            </div>
        @empty
            <p>No replies yet.</p>
        @endforelse
        @unless ($ticket->isClosed())
            <form method="post" action="{{ route('tickets.comment', $ticket) }}">
                @csrf
                <label>Reply
                    <textarea name="body" rows="4" required maxlength="5000">{{ old('body') }}</textarea>
                </label>
                @if ($manage)
                    <label><input type="checkbox" name="is_internal" value="1" @checked(old('is_internal'))> Internal note</label>
                @endif
                <button>Post comment</button>
            </form>
        @endunless
    </article>
    <aside>
        <h2>{{ $ticket->status_label }}</h2>
        <p>{{ $ticket->category_label }} · {{ $ticket->priority_label }} priority</p>
        <p>Officer: {{ $ticket->assignee?->name ?? 'Unassigned' }}</p>
        <p>Due: {{ $ticket->sla_due_at?->timezone('Asia/Kuala_Lumpur')->format('d M Y, H:i').' MYT' }}</p>
        @if ($ticket->isOverdue()) <strong>Overdue</strong> @endif
        @can('assign', $ticket)
            <hr>
            @if ($officers->isEmpty())
                <p>No active ICT officers available.</p>
            @else
                <form method="post" action="{{ route('tickets.assign', $ticket) }}">
                    @csrf
                    @method('PATCH')
                    <label>Assign officer
                        <select name="assigned_to" required>
                            <option value="">Choose officer</option>
                            @foreach ($officers as $officer)
                                <option value="{{ $officer->id }}" @selected($ticket->assigned_to === $officer->id)>{{ $officer->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <button>Save assignment</button>
                </form>
            @endif
        @endcan
        @if ($next)
            <hr>
            <form method="post" action="{{ route('tickets.status', $ticket) }}">
                @csrf
                @method('PATCH')
                <label>Change status
                    <select name="status" required>
                        @foreach ($next as $value)
                            <option value="{{ $value }}">{{ str($value)->headline() }}</option>
                        @endforeach
                    </select>
                </label>
                <button>Update status</button>
            </form>
        @endif
    </aside>
</div>
@endsection
