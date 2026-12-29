<div class="card"><div class="list-group list-group-flush rounded-4">
    @forelse ($tickets as $ticket)
        <a class="list-group-item list-group-item-action ticket-row {{ $ticket->priority->color() === 'danger' && ! $ticket->status->isFinished() ? 'urgent' : '' }}" href="{{ route('tickets.show', $ticket) }}">
            <div class="min-w-0">
                <div class="fw-semibold text-truncate">{{ $ticket->title }}</div>
                <div class="small text-secondary text-truncate">{{ $ticket->number }} · {{ $ticket->company->trade_name }} · {{ $ticket->requester->name }} · {{ $ticket->created_at->timezone(config('ideiadesk.timezone'))->format('d/m H:i') }}</div>
            </div>
            <div class="d-flex gap-2 align-items-center flex-wrap justify-content-end">
                @if ($ticket->priority->color() === 'danger')<span class="badge text-bg-danger">{{ $ticket->priority->label() }}</span>@endif
                @include('tickets.sla-badge')
                <span class="badge text-bg-{{ $ticket->status->color() }}">{{ $ticket->status->label() }}</span>
            </div>
        </a>
    @empty
        <div class="list-group-item text-center text-secondary py-4">{{ $empty }}</div>
    @endforelse
</div></div>
