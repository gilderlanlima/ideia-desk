@extends('layouts.app')
@section('title', $project->name)

@section('content')
<a class="small text-decoration-none" href="{{ route('projects.index') }}"><i class="bi bi-arrow-left"></i> Projetos</a>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 my-2">
    <div><h1 class="h4 fw-bold mb-0">{{ $project->name }}</h1><div class="small text-secondary">{{ $project->company?->trade_name ?? 'Interno' }}@if ($project->description) · {{ $project->description }}@endif</div></div>
    <div class="d-flex gap-2">
        <button class="btn btn-primary" type="button" data-bs-toggle="collapse" data-bs-target="#nova-tarefa"><i class="bi bi-plus-lg"></i> Tarefa</button>
        <form method="post" action="{{ route('projects.archive', $project) }}">@csrf<button class="btn btn-outline-secondary">{{ $project->is_archived ? 'Reativar' : 'Arquivar' }}</button></form>
    </div>
</div>
<div class="collapse @if ($errors->any()) show @endif" id="nova-tarefa">
    <form method="post" action="{{ route('tasks.store', $project) }}" class="card mb-3" style="max-width: 640px">
        @csrf
        <div class="card-body d-flex flex-column gap-2">@include('tasks.fields')<button class="btn btn-primary">Criar tarefa</button></div>
    </form>
</div>

<div class="board">
    @foreach (\App\Models\Task::STATUSES as $status => $label)
        <section class="board-column" data-column="{{ $status }}" aria-label="{{ $label }}">
            <h2 class="h6 fw-bold">{{ $label }} <span class="badge badge-off" data-count>{{ ($columns[$status] ?? collect())->count() }}</span></h2>
            <div class="board-list">
                @foreach ($columns[$status] ?? [] as $task)
                    <a class="board-card" href="{{ route('tasks.edit', $task) }}" draggable="true" data-id="{{ $task->id }}" data-move="{{ route('tasks.move', $task) }}">
                        <div class="fw-semibold">{{ $task->title }}</div>
                        <div class="d-flex flex-wrap gap-1 small mt-1">
                            @if ($task->priority === 'alta')<span class="badge text-bg-warning">Alta</span>@endif
                            @if ($task->due_date)<span class="badge {{ $task->isLate() ? 'text-bg-danger' : 'badge-off' }}">{{ $task->due_date->format('d/m') }}</span>@endif
                            @if ($task->assignee)<span class="text-secondary">{{ $task->assignee->name }}</span>@endif
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endforeach
</div>
<meta name="board-token" content="{{ csrf_token() }}">
<p class="small text-secondary mt-2">Arraste os cartões entre as colunas. No celular, toque no cartão e troque a coluna.</p>
@endsection
