@extends('layouts.app')
@section('title', 'Atividades')

@section('content')
@php
    $duration = fn ($m) => \App\Services\Reports::duration($m);
    $mine = $person->id === auth()->id();
@endphp
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
    <h1 class="h4 fw-bold mb-0">{{ $mine ? 'Minhas atividades' : 'Atividades de '.$person->name }}</h1>
    <form method="get" class="d-flex flex-wrap gap-2 align-items-end">
        @if ($people->count() > 1)
            <div><label class="form-label" for="pessoa">Pessoa</label><select class="form-select" id="pessoa" name="pessoa">@foreach ($people as $option)<option value="{{ $option->id }}" @selected($option->id === $person->id)>{{ $option->name }}</option>@endforeach</select></div>
        @endif
        <div><label class="form-label" for="de">De</label><input class="form-control" type="date" id="de" name="de" value="{{ $from }}"></div>
        <div><label class="form-label" for="ate">Até</label><input class="form-control" type="date" id="ate" name="ate" value="{{ $to }}"></div>
        <button class="btn btn-outline-primary">Filtrar</button>
        <button class="btn btn-outline-secondary" name="formato" value="csv"><i class="bi bi-file-earmark-spreadsheet"></i> Excel</button>
    </form>
</div>

@if ($mine)
    <form method="post" action="{{ route('activities.store') }}" class="card mb-3">
        @csrf
        <div class="card-body d-flex flex-column gap-2">
            @include('activities.fields')
            <div><button class="btn btn-primary"><i class="bi bi-plus-lg"></i> Registrar</button></div>
        </div>
    </form>
@endif

@if ($pending->isNotEmpty())
    <h2 class="h6 fw-bold">A fazer <span class="badge badge-off">{{ $pending->count() }}</span></h2>
    <div class="card mb-3"><div class="list-group list-group-flush">
        @foreach ($pending as $item)
            <div class="list-group-item bg-transparent d-flex gap-2 align-items-center">
                @if ($mine)<form method="post" action="{{ route('activities.done', $item) }}">@csrf<button class="btn btn-sm btn-outline-primary" aria-label="Concluir"><i class="bi bi-check-lg"></i></button></form>@endif
                <div class="flex-grow-1 min-w-0"><div class="pre-line">{{ $item->description }}</div>
                    <div class="small text-secondary">desde {{ $item->happened_on->format('d/m') }}@if ($item->company) · {{ $item->company->trade_name }}@endif @if ($item->category) · {{ $item->category->name }}@endif</div></div>
                @if ($mine)<a class="btn btn-sm btn-outline-secondary" href="{{ route('activities.edit', $item) }}" aria-label="Editar"><i class="bi bi-pencil"></i></a>@endif
            </div>
        @endforeach
    </div></div>
@endif

<p class="text-secondary">{{ $total }} atividades no período · {{ $duration($minutes) }} registradas</p>
@forelse ($days as $date => $items)
    <h2 class="h6 fw-bold">{{ \Illuminate\Support\Str::ucfirst(\Carbon\Carbon::parse($date)->locale('pt_BR')->translatedFormat('l, d \d\e F')) }}
        @if ($items->sum('minutes'))<span class="badge badge-soft">{{ $duration($items->sum('minutes')) }}</span>@endif</h2>
    <div class="card mb-3"><div class="list-group list-group-flush">
        @foreach ($items as $row)
            <div class="list-group-item bg-transparent d-flex gap-2 align-items-center">
                <i class="bi bi-{{ $row['ticket'] ? 'ticket-detailed' : 'check2-circle' }} text-secondary"></i>
                <div class="flex-grow-1 min-w-0"><div class="pre-line">{{ $row['description'] }}</div>
                    <div class="small text-secondary">{{ collect([$row['company'], $row['category'], $row['minutes'] ? $row['minutes'].' min' : null, $row['ticket']?->number])->filter()->implode(' · ') }}</div></div>
                @if ($row['ticket'])
                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('tickets.show', $row['ticket']) }}" aria-label="Abrir chamado"><i class="bi bi-arrow-right"></i></a>
                @elseif ($mine)
                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('activities.edit', $row['activity']) }}" aria-label="Editar"><i class="bi bi-pencil"></i></a>
                @endif
            </div>
        @endforeach
    </div></div>
@empty
    <p class="text-secondary">Nada registrado neste período.</p>
@endforelse
@endsection
