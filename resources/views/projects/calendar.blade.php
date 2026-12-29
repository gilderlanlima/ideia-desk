@extends('layouts.app')
@section('title', 'Calendário')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <a class="btn btn-outline-secondary" href="{{ route('calendar', ['mes' => $first->subMonth()->format('Y-m')]) }}" aria-label="Mês anterior"><i class="bi bi-chevron-left"></i></a>
    <h1 class="h4 fw-bold mb-0 text-capitalize">{{ $first->locale('pt_BR')->translatedFormat('F Y') }}</h1>
    <a class="btn btn-outline-secondary" href="{{ route('calendar', ['mes' => $first->addMonth()->format('Y-m')]) }}" aria-label="Próximo mês"><i class="bi bi-chevron-right"></i></a>
</div>
@php($today = now(config('ideiadesk.timezone'))->toDateString())
<div class="calendar">
    @foreach (['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'] as $day)<div class="calendar-head">{{ $day }}</div>@endforeach
    @for ($day = $start; $day <= $end; $day = $day->addDay())
        <div @class(['calendar-day', 'outside' => $day->month !== $first->month, 'today' => $day->toDateString() === $today, 'empty' => ! $events->has($day->toDateString())])>
            <div class="small fw-bold">{{ $day->day }}<span class="d-md-none text-secondary">/{{ $day->format('m') }}</span></div>
            @foreach ($events[$day->toDateString()] ?? [] as $event)
                <a @class(['calendar-event', 'done' => $event['done']]) href="{{ $event['url'] }}" title="{{ $event['title'] }}"><i class="bi bi-{{ $event['type'] === 'task' ? 'check2-square' : 'ticket-detailed' }}"></i> {{ $event['title'] }}</a>
            @endforeach
        </div>
    @endfor
</div>
<p class="small text-secondary mt-2">Mostra o prazo das tarefas e a previsão de conclusão dos chamados.</p>
@endsection
