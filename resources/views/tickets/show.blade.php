@extends('layouts.app')
@section('title', $ticket->number)

@section('content')
@php
    $tz = config('ideiadesk.timezone');
    $when = fn ($date) => $date?->timezone($tz)->format('d/m/Y H:i');
@endphp

<a class="small text-decoration-none" href="{{ route('tickets.index') }}"><i class="bi bi-arrow-left"></i> Chamados</a>
<div class="d-flex flex-wrap gap-2 align-items-center mt-1">
    <span class="text-secondary fw-semibold">{{ $ticket->number }}</span>
    <span class="badge text-bg-{{ $ticket->status->color() }}">{{ $ticket->status->label() }}</span>
    <span class="badge text-bg-{{ $ticket->priority->color() }}">{{ $ticket->priority->label() }}</span>
    @include('tickets.sla-badge')
    @can('manage-platform')<a class="btn btn-sm btn-outline-secondary ms-auto" href="{{ route('access.ticket', $ticket) }}"><i class="bi bi-person-lock"></i> Acesso</a>@endcan
</div>
<h1 class="page-title my-2">{{ $ticket->title }}</h1>

@can('confirm', $ticket)
    <div class="alert alert-success d-flex flex-wrap gap-2 align-items-center justify-content-between">
        <span>O suporte marcou como resolvido. Funcionou?</span>
        <form method="post" action="{{ route('tickets.confirm', $ticket) }}" class="d-flex gap-2">
            @csrf
            <button class="btn btn-primary" name="solved" value="1">Sim, concluir</button>
            <button class="btn btn-outline-danger" name="solved" value="0">Ainda não</button>
        </form>
    </div>
@endcan

<div class="ticket-layout">
    <div class="d-flex flex-column gap-3 min-w-0">
        <div class="card"><div class="card-body">
            <dl class="ticket-facts">
                <dt>Responsável</dt><dd>{{ $ticket->assignee?->name ?? 'Nenhum responsável' }}</dd>
                <dt>Previsão</dt><dd>{{ $ticket->due_date?->format('d/m/Y') ?? 'Sem data de conclusão' }}</dd>
                <dt>Categoria</dt><dd>{{ $ticket->category?->name ?? 'Sem categoria' }}</dd>
                @can('attend', $ticket)
                    @if ($ticket->resolve_due_at)<dt>Prazo para resolver</dt><dd>{{ $when($ticket->resolve_due_at) }}</dd>@endif
                @endcan
                <dt>Loja</dt><dd>{{ $ticket->company->trade_name }}</dd>
                @if ($ticket->equipment)<dt>Equipamento</dt><dd>{{ $ticket->equipment->name }}</dd>@endif
                <dt>Aberto por</dt><dd>{{ $ticket->requester->name }} em {{ $when($ticket->created_at) }}</dd>
                @if ($ticket->resolved_at)<dt>Resolvido em</dt><dd>{{ $when($ticket->resolved_at) }}</dd>@endif
                @if ($ticket->closed_at)<dt>Encerrado em</dt><dd>{{ $when($ticket->closed_at) }}</dd>@endif
            </dl>
            <h2 class="h6 fw-bold mt-3">Descrição</h2>
            <div class="pre-line">{{ $ticket->description }}</div>
            @include('tickets.photos', ['items' => $photos])
        </div></div>

        {{-- Como no WhatsApp: o seu lado à direita. Quem atende vê a equipe junta; a loja vê a própria à direita --}}
        @php $me = auth()->id(); @endphp
        <ol class="chat" aria-label="Conversa do chamado">
            @foreach ($timeline as $item)
                @if ($item instanceof \App\Models\TicketComment)
                    @php $sent = $ticket->isSentSide($item, auth()->user()); @endphp
                    <li class="bubble {{ $sent ? 'sent' : 'received' }} {{ $item->is_internal ? 'internal' : '' }}">
                        @if ($item->user_id !== $me)<div class="who">{{ $item->user->name }}</div>@endif
                        @if ($item->is_internal)<div class="note"><i class="bi bi-lock"></i> Nota interna</div>@endif
                        @if ($item->body)<div class="pre-line">{{ $item->body }}</div>@endif
                        @include('tickets.photos', ['items' => $item->attachments])
                        <time datetime="{{ $item->created_at->toIso8601String() }}">{{ $when($item->created_at) }}</time>
                    </li>
                @else
                    <li class="notice"><span><strong>{{ $item->user->name }}</strong> {{ $item->description }} · {{ $when($item->created_at) }}</span></li>
                @endif
            @endforeach
        </ol>

        @can('comment', $ticket)
            <form method="post" action="{{ route('tickets.comment', $ticket) }}" enctype="multipart/form-data" class="card" id="resposta">
                @csrf
                <div class="card-body d-flex flex-column gap-2">
                    <label class="visually-hidden" for="body">Mensagem</label>
                    <textarea class="form-control" id="body" name="body" rows="3" placeholder="Escreva uma mensagem">{{ old('body') }}</textarea>
                    @include('tickets.photo-input', ['id' => 'reply-photos'])
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                        @can('attend', $ticket)
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" id="internal" name="internal" value="1">
                                <label class="form-check-label" for="internal">Nota interna (o solicitante não vê)</label>
                            </div>
                        @else
                            <span></span>
                        @endcan
                        <button class="btn btn-primary" type="submit"><i class="bi bi-send"></i> Enviar</button>
                    </div>
                </div>
            </form>
        @endcan
    </div>

    @can('attend', $ticket)
        <aside class="d-flex flex-column gap-3">
            @if (! $ticket->status->isFinished() && $ticket->assignee_id !== auth()->id())
                <form method="post" action="{{ route('tickets.assume', $ticket) }}">
                    @csrf
                    <button class="btn btn-primary w-100" type="submit"><i class="bi bi-person-check"></i> Assumir chamado</button>
                </form>
            @endif
            @if ($machines->isNotEmpty())
                <div class="card"><div class="card-body">
                    <h2 class="h6 fw-bold">Acesso remoto da loja</h2>
                    @foreach ($machines as $machine)
                        <div class="mb-2 {{ $machine->id === $ticket->equipment_id ? 'border-start border-3 border-success ps-2' : '' }}">
                            <div class="small fw-semibold">{{ $machine->name }}</div>
                            @if ($machine->anydesk)<div class="small">AnyDesk: @include('equipment.remote', ['tool' => 'anydesk', 'code' => $machine->anydesk])</div>@endif
                            @if ($machine->teamviewer)<div class="small">TeamViewer: @include('equipment.remote', ['tool' => 'teamviewer', 'code' => $machine->teamviewer])</div>@endif
                        </div>
                    @endforeach
                </div></div>
            @endif
            <form method="post" action="{{ route('tickets.update', $ticket) }}" class="card">
                @csrf @method('put')
                <div class="card-body d-flex flex-column gap-3">
                    <h2 class="h6 fw-bold mb-0">Atendimento</h2>
                    <div><label class="form-label" for="category_id">Categoria</label>
                        <select class="form-select" id="category_id" name="category_id">
                            <option value="">Sem categoria</option>
                            @foreach ($categories as $category)<option value="{{ $category->id }}" @selected($ticket->category_id === $category->id)>{{ $category->name }}</option>@endforeach
                        </select></div>
                    <div><label class="form-label" for="status">Status</label>
                        <select class="form-select" id="status" name="status">
                            @foreach (\App\Enums\TicketStatus::cases() as $status)<option value="{{ $status->value }}" @selected($ticket->status === $status)>{{ $status->label() }}</option>@endforeach
                        </select></div>
                    <div><label class="form-label" for="priority">Prioridade</label>
                        <select class="form-select" id="priority" name="priority">
                            @foreach (\App\Enums\TicketPriority::cases() as $priority)<option value="{{ $priority->value }}" @selected($ticket->priority === $priority)>{{ $priority->label() }}</option>@endforeach
                        </select></div>
                    <div><label class="form-label" for="assignee_id">Responsável</label>
                        <select class="form-select" id="assignee_id" name="assignee_id">
                            <option value="">Nenhum</option>
                            @foreach ($attendants as $attendant)<option value="{{ $attendant->id }}" @selected($ticket->assignee_id === $attendant->id)>{{ $attendant->name }}</option>@endforeach
                        </select></div>
                    <div><label class="form-label" for="due_date">Previsão de conclusão</label>
                        <input class="form-control" type="date" id="due_date" name="due_date" value="{{ $ticket->due_date?->format('Y-m-d') }}"></div>
                    <button class="btn btn-outline-primary" type="submit">Salvar alterações</button>
                </div>
            </form>

            <form method="post" action="{{ route('tickets.time', $ticket) }}" class="card">
                @csrf
                <div class="card-body d-flex flex-column gap-2">
                    <h2 class="h6 fw-bold mb-0">Tempo gasto @if ($entries->sum('minutes'))<span class="badge badge-soft">{{ intdiv($entries->sum('minutes'), 60) }}h{{ str_pad($entries->sum('minutes') % 60, 2, '0', STR_PAD_LEFT) }}</span>@endif</h2>
                    <div class="row g-2">
                        <div class="col-5"><input class="form-control" type="number" name="minutes" min="1" max="1440" placeholder="Minutos" aria-label="Minutos" required></div>
                        <div class="col-7"><input class="form-control" type="date" name="worked_on" value="{{ now(config('ideiadesk.timezone'))->toDateString() }}" aria-label="Data" required></div>
                    </div>
                    <input class="form-control" name="note" maxlength="200" placeholder="O que foi feito (opcional)" aria-label="O que foi feito">
                    <button class="btn btn-outline-primary" type="submit">Registrar tempo</button>
                    @foreach ($entries->take(8) as $entry)
                        <div class="small border-top pt-1">{{ $entry->worked_on->format('d/m') }} · {{ $entry->minutes }} min · {{ $entry->user->name }}@if ($entry->note)<div class="text-secondary">{{ $entry->note }}</div>@endif</div>
                    @endforeach
                </div>
            </form>
        </aside>
    @endcan
</div>
@endsection
