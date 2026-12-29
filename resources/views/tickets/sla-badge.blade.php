@can('attend', $ticket)
    @if ($ticket->slaState() === 'atrasado')<span class="badge text-bg-danger"><i class="bi bi-alarm"></i> Atrasado</span>
    @elseif ($ticket->slaState() === 'vencendo')<span class="badge text-bg-warning"><i class="bi bi-alarm"></i> Vencendo</span>@endif
@endcan
