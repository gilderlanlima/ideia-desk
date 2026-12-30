@extends('layouts.app')
@section('title', 'Projetos')

@section('content')
@php $tz = config('ideiadesk.timezone'); @endphp
<h1 class="h4 fw-bold mb-3">Projetos</h1>
@foreach ($requestable as $project)
    <form method="post" action="{{ route('store.projects.request', $project) }}" class="d-flex gap-2 mb-2" style="max-width: 36rem">
        @csrf
        <input class="form-control" name="title" placeholder="Nova solicitação em {{ $project->name }}" aria-label="Nova solicitação em {{ $project->name }}" maxlength="180" required>
        <button class="btn btn-primary">Solicitar</button>
    </form>
@endforeach
@if (! $selected)
    <p class="text-secondary">Nenhum item para a sua loja por enquanto.</p>
@else
<div class="pview with-panel">
    <div class="min-w-0">
        @foreach ($groups as $name => $items)
            <h2 class="h6 fw-bold">{{ $name }}</h2>
            <div class="card mb-3"><div class="list-group list-group-flush">
                @foreach ($items as $item)
                    <a @class(['list-group-item list-group-item-action bg-transparent', 'fw-bold' => $item->id === $selected->id]) @if ($item->id === $selected->id) aria-current="true" @endif href="{{ route('store.projects', ['item' => $item->id]) }}">{{ $item->title }}</a>
                @endforeach
            </div></div>
        @endforeach
    </div>
    <section class="card ppanel" aria-label="{{ $selected->title }}">
        <div class="card-header">
            <h2 class="h5 fw-bold mb-0 text-break">{{ $selected->title }}</h2>
            <div class="small text-secondary">{{ $selected->project->name }} · {{ $selected->company->trade_name }}</div>
        </div>
        <div class="ppanel-body" data-scroll-end>
            @if (trim((string) $selected->description) !== '' || $photos->isNotEmpty())
                <div class="pentry border-bottom pb-3">
                    <div class="pre-line text-break">{{ $selected->description }}</div>
                    @include('tickets.photos', ['items' => $photos, 'ticket' => $selected])
                </div>
            @endif
            @forelse ($comments as $comment)
                <div class="pentry">
                    <span class="pavatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($comment->user->name, 0, 2)) }}</span>
                    <div class="min-w-0">
                        <div><strong>{{ $comment->user->name }}</strong> <span class="small text-secondary">· {{ $comment->created_at->timezone($tz)->format('d/m/Y H:i') }}</span></div>
                        @if ($comment->body)<div class="pre-line text-break">{{ $comment->body }}</div>@endif
                        @include('tickets.photos', ['items' => $comment->attachments, 'ticket' => $selected])
                    </div>
                </div>
            @empty
                <p class="text-secondary small mb-0">Nenhum registro ainda.</p>
            @endforelse
        </div>
        @if (\App\Support\Access::ticketLevel(auth()->user(), $selected) === 'participate' && auth()->user()->can('comment', $selected))
            <form method="post" action="{{ route('tickets.comment', $selected) }}" class="card-footer d-flex flex-column gap-2">
                @csrf
                <textarea class="form-control" name="body" rows="2" maxlength="10000" placeholder="Escrever (Ctrl+Enter envia)" aria-label="Escrever" data-submit-ctrl-enter required></textarea>
                <button class="btn btn-primary align-self-end"><i class="bi bi-send"></i> Enviar</button>
            </form>
        @endif
    </section>
</div>
@endif
@endsection
