@extends('layouts.app')
@section('title', 'Chamados')

@section('content')
<div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
    <h1 class="page-title">Chamados</h1>
    <a class="btn btn-primary" href="{{ route('tickets.create') }}"><i class="bi bi-plus-lg"></i> Novo chamado</a>
</div>

<div class="d-flex flex-wrap gap-2 justify-content-between mb-3">
    <nav class="nav nav-pills gap-1" aria-label="Filtro de chamados">
        @foreach (\App\Http\Controllers\TicketController::VIEWS as $key => $label)
            <a @class(['nav-link', 'active' => $view === $key]) href="{{ route('tickets.index', ['ver' => $key, 'q' => $search ?: null]) }}">{{ $label }}</a>
        @endforeach
    </nav>
    <form class="d-flex gap-2" method="get" role="search">
        <input type="hidden" name="ver" value="{{ $view }}">
        <input class="form-control" type="search" name="q" value="{{ $search }}" placeholder="Número ou assunto" aria-label="Buscar chamado">
        <button class="btn btn-outline-primary">Buscar</button>
    </form>
</div>

@include('tickets.list', ['empty' => $search !== '' ? 'Nenhum chamado encontrado para essa busca.' : 'Nenhum chamado aqui.'])
<div class="mt-3">{{ $tickets->links() }}</div>
@endsection
