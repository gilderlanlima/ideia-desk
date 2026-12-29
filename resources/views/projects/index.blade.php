@extends('layouts.app')
@section('title', 'Projetos')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 fw-bold mb-0">{{ $archived ? 'Projetos arquivados' : 'Projetos' }}</h1>
    <a class="small" href="{{ route('projects.index', $archived ? [] : ['arquivados' => 1]) }}">{{ $archived ? 'Ver os ativos' : 'Ver arquivados' }}</a>
</div>
<div class="row g-3">
    <div class="col-lg-8"><div class="row g-3">
        @forelse ($projects as $project)
            <div class="col-md-6"><a class="card h-100 text-decoration-none text-reset" href="{{ route('projects.show', $project) }}"><div class="card-body">
                <div class="fw-bold">{{ $project->name }}</div>
                <div class="small text-secondary">{{ $project->company?->trade_name ?? 'Interno' }}</div>
                <div class="small mt-2">{{ $project->open_count + $project->open_tickets_count }} em aberto de {{ $project->tasks_count + $project->tickets_count }}</div>
            </div></a></div>
        @empty
            <p class="text-secondary">Nenhum projeto ainda. Crie o primeiro ao lado.</p>
        @endforelse
    </div></div>
    <div class="col-lg-4">
        <form method="post" action="{{ route('projects.store') }}" class="card">
            @csrf
            <div class="card-body d-flex flex-column gap-2">
                <h2 class="h6 fw-bold">Novo projeto</h2>
                <input class="form-control" name="name" placeholder="Nome" aria-label="Nome" maxlength="120" required>
                <textarea class="form-control" name="description" rows="2" placeholder="Descrição (opcional)" aria-label="Descrição"></textarea>
                <select class="form-select" name="company_id" aria-label="Empresa">
                    @if (auth()->user()->is_master)<option value="">Interno (sem empresa)</option>@endif
                    @foreach ($companies as $company)<option value="{{ $company->id }}">{{ $company->trade_name }}</option>@endforeach
                </select>
                <button class="btn btn-primary">Criar projeto</button>
            </div>
        </form>
    </div>
</div>
@endsection
