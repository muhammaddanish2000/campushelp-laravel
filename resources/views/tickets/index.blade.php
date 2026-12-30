@extends('tickets.layout')
@section('title', 'Tickets')
@section('content')
<h1>Service tickets</h1>
<div class="columns">
    <article>
        <h2>{{ auth()->user()->isAdmin() ? 'All tickets' : (auth()->user()->isIctOfficer() ? 'Submitted by or assigned to me' : 'My tickets') }}</h2>
        @forelse ($tickets as $item)
            <div class="entry">
                <a href="{{ route('tickets.show', $item) }}">{{ $item->ticket_no }} · {{ $item->subject }}</a>
                <small>{{ $item->category_label }} · {{ $item->priority_label }} · {{ $item->status_label }}</small>
                @include('tickets.sla', ['record' => $item, 'detail' => false, 'canManage' => false])
            </div>
        @empty
            <p>No tickets yet.</p>
        @endforelse
        @if ($tickets->hasPages())
            <div class="paging">
                @if ($tickets->previousPageUrl()) <a href="{{ $tickets->previousPageUrl() }}">Previous</a> @endif
                <span>Page {{ $tickets->currentPage() }} of {{ $tickets->lastPage() }}</span>
                @if ($tickets->nextPageUrl()) <a href="{{ $tickets->nextPageUrl() }}">Next</a> @endif
            </div>
        @endif
    </article>
    <aside>
        <h2>Submit a request</h2>
        <form method="post" action="{{ route('tickets.store') }}">
            @csrf
            <label>Subject
                <input name="subject" required maxlength="160" value="{{ old('subject') }}">
            </label>
            <label>Category
                <select name="category" required>
                    <option value="">Select a category</option>
                    @foreach (\App\Models\Ticket::CATEGORIES as $value)
                        <option value="{{ $value }}" @selected(old('category') === $value)>{{ str($value)->headline() }}</option>
                    @endforeach
                </select>
            </label>
            <label>Priority
                <select name="priority" required>
                    @foreach (\App\Models\Ticket::PRIORITIES as $value)
                        <option value="{{ $value }}" @selected(old('priority', 'medium') === $value)>{{ ucfirst($value) }}</option>
                    @endforeach
                </select>
            </label>
            <label>Description
                <textarea name="description" rows="6" required maxlength="5000">{{ old('description') }}</textarea>
                <small>Leave out passwords and verification codes.</small>
            </label>
            <button>Submit ticket</button>
        </form>
    </aside>
</div>
@endsection
