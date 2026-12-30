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
            <div class="col-md-6"><a class="card pcard pc-{{ $project->color }} h-100 text-decoration-none text-reset" href="{{ route('projects.show', $project) }}"><div class="card-body">
                <div class="d-flex justify-content-between gap-2"><span class="fw-bold">{{ $project->name }}</span>@if ($project->priority->value !== 'normal')<span class="badge text-bg-{{ $project->priority->color() }} align-self-start">{{ $project->priority->label() }}</span>@endif</div>
                <div class="small text-secondary">{{ $project->company?->trade_name ?? 'Interno' }}@if ($project->visible_to_stores) · <i class="bi bi-eye"></i> Loja vê@endif</div>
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
                <label class="form-label small mb-0" for="project-company">Vincular a uma loja ou empresa</label>
                <select class="form-select" id="project-company" name="company_id">
                    @if (auth()->user()->is_master)<option value="">Interno (sem empresa)</option>@endif
                    @foreach ($companies as $company)<option value="{{ $company->id }}">{{ $company->trade_name }}</option>@endforeach
                </select>
                <label class="form-check mb-0"><input class="form-check-input" type="checkbox" name="visible_to_stores" value="1"> <span class="form-check-label">A loja pode ver os itens dela</span></label>
                @include('projects.appearance', ['project' => null])
                <button class="btn btn-primary">Criar projeto</button>
            </div>
        </form>
    </div>
</div>
@endsection
