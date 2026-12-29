@extends('layouts.app')
@section('title', 'Início')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
    <div>
        <h1 class="page-title">Olá, {{ strtok(auth()->user()->name, ' ') }}</h1>
        <div class="text-secondary">{{ $currentCompany->get()?->trade_name ?? 'Visão de todas as empresas' }}</div>
    </div>
    @if ($canOpen)
        <a class="btn btn-primary btn-lg" href="{{ route('tickets.create') }}"><i class="bi bi-plus-lg"></i> Novo chamado</a>
    @endif
</div>

@if ($companies->isEmpty())
    <div class="card"><div class="card-body text-center py-5">
        @can('manage-platform')
            <h2 class="h5">Comece cadastrando a primeira empresa</h2>
            <p class="text-secondary">Depois cadastre os usuários e vincule cada um à empresa dele.</p>
            <a class="btn btn-primary" href="{{ route('companies.create') }}">Cadastrar empresa</a>
        @else
            <h2 class="h5">Sua conta ainda não está ligada a uma empresa</h2>
            <p class="text-secondary mb-0">Peça ao suporte para fazer o vínculo.</p>
        @endcan
    </div></div>
@else
    <div class="row g-3 mb-4">
        @foreach ([['Em aberto', $openCount, 'abertos'], ['Urgentes em aberto', $urgentCount, 'abertos'], ['Aguardando resposta', $waitingCount, 'aguardando']] as [$label, $value, $view])
            <div class="col-sm-4"><a class="card text-decoration-none h-100" href="{{ route('tickets.index', ['ver' => $view]) }}"><div class="card-body">
                <div class="text-secondary">{{ $label }}</div>
                <div class="stat">{{ $value }}</div>
            </div></a></div>
        @endforeach
    </div>
    <h2 class="h6 fw-bold">Movimentados recentemente</h2>
    @include('tickets.list', ['empty' => 'Nenhum chamado em aberto.'])
    @if ($charts)
        @include('partials.charts')
    @endif
@endif
@endsection
