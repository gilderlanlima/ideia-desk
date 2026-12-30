@extends('layouts.app')
@section('title', $project->name)

@section('content')
@php
    $tz = config('ideiadesk.timezone');
    $draggable = $search === '';
@endphp
<a class="small text-decoration-none" href="{{ route('projects.index') }}"><i class="bi bi-arrow-left"></i> Projetos</a>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 my-2">
    <div><h1 class="h4 fw-bold mb-0"><span class="pdot pc-{{ $project->color }}"></span> {{ $project->name }} @if ($project->priority->value !== 'normal')<span class="badge text-bg-{{ $project->priority->color() }} fs-6 align-middle">{{ $project->priority->label() }}</span>@endif</h1><div class="small text-secondary">{{ $project->company?->trade_name ?? 'Interno' }}@if ($project->description) · {{ $project->description }}@endif</div></div>
    <div class="d-flex flex-wrap gap-2">
        <div class="btn-group" role="group" aria-label="Forma de ver">
            <a @class(['btn', 'btn-primary' => ! $board, 'btn-outline-secondary' => $board]) href="{{ route('projects.show', [$project, 'view' => 'lista']) }}"><i class="bi bi-list-ul"></i> Lista</a>
            <a @class(['btn', 'btn-primary' => $board, 'btn-outline-secondary' => ! $board]) href="{{ route('projects.show', [$project, 'view' => 'quadro']) }}"><i class="bi bi-kanban"></i> Quadro</a>
        </div>
        <details class="dropdown">
            <summary class="btn btn-outline-secondary"><i class="bi bi-palette"></i> Cor</summary>
            <form method="post" action="{{ route('projects.appearance', $project) }}" class="card shadow position-absolute p-3 d-flex flex-column gap-2" style="z-index: 1020; width: 17rem">
                @csrf
                @include('projects.appearance')
                <button class="btn btn-primary">Salvar</button>
            </form>
        </details>
        <form method="get" class="d-flex gap-2">
            <input class="form-control" type="search" name="q" value="{{ $search }}" placeholder="Buscar neste projeto" aria-label="Buscar neste projeto">
            <button class="btn btn-outline-primary" aria-label="Buscar"><i class="bi bi-search"></i></button>
        </form>
        <form method="post" action="{{ route('projects.share', $project) }}">@csrf<button class="btn {{ $project->visible_to_stores ? 'btn-primary' : 'btn-outline-secondary' }}" aria-pressed="{{ $project->visible_to_stores ? 'true' : 'false' }}"><i class="bi bi-{{ $project->visible_to_stores ? 'eye' : 'eye-slash' }}"></i> {{ $project->visible_to_stores ? 'Loja vê' : 'Só equipe' }}</button></form>
        @can('manage-platform')<a class="btn btn-outline-secondary" href="{{ route('access.project', $project) }}"><i class="bi bi-person-lock"></i> Acesso</a>@endcan
        <form method="post" action="{{ route('projects.archive', $project) }}">@csrf<button class="btn btn-outline-secondary">{{ $project->is_archived ? 'Reativar' : 'Arquivar' }}</button></form>
    </div>
</div>

<div @class(['pview', 'with-panel' => $selected])>
    <div class="min-w-0">
        @if ($board)
            @include('projects.board')
        @else
        <div class="card">
            <div class="plist-head"><span></span><span>Nome</span><span class="plist-store">Loja</span><span class="plist-who">Responsável</span><span class="plist-date">Conclusão</span></div>
            <ul class="plist" data-sortable="{{ route('projects.items.reorder', $project) }}">
                @foreach ($open as $item)
                    @include('projects.row')
                @endforeach
            </ul>
            @if ($open->isEmpty())<p class="text-secondary small px-3 py-2 mb-0">{{ $search !== '' ? 'Nada em aberto com essa busca.' : 'Nada em aberto.' }}</p>@endif
            <form method="post" action="{{ route('projects.items.store', $project) }}" class="plist-add">
                @csrf
                <i class="bi bi-plus-lg text-secondary"></i>
                <input class="form-control form-control-sm" name="title" placeholder="Adicionar uma tarefa" aria-label="Nome da nova tarefa" maxlength="180" required>
                @unless ($project->company_id)
                    <select class="form-select form-select-sm" name="company_id" aria-label="Loja" required>
                        <option value="">Loja…</option>
                        @foreach ($companies as $company)<option value="{{ $company->id }}">{{ $company->trade_name }}</option>@endforeach
                    </select>
                @endunless
                <button class="btn btn-sm btn-primary">Incluir</button>
            </form>
        </div>
        @if ($draggable && $open->count() > 1)<p class="small text-secondary mt-1">Arraste uma linha para mudar a ordem.</p>@endif

        @if ($tasks->isNotEmpty())
            <h2 class="h6 fw-bold mt-4">Tarefas avulsas</h2>
            <div class="card"><div class="list-group list-group-flush">
                @foreach ($tasks as $task)
                    <a class="list-group-item list-group-item-action bg-transparent" href="{{ route('tasks.edit', $task) }}">{{ $task->title }} <span class="small text-secondary">· {{ \App\Models\Task::STATUSES[$task->status] ?? $task->status }}</span></a>
                @endforeach
            </div></div>
        @endif

        @if ($done->total())
            <details class="mt-4" @if ($search !== '' || $open->isEmpty() || request('page')) open @endif>
                <summary class="h6 fw-bold">Concluídas <span class="badge badge-off">{{ $done->total() }}</span></summary>
                <div class="card mt-2"><ul class="plist">
                    @foreach ($done as $item)
                        @include('projects.row', ['draggable' => false])
                    @endforeach
                </ul></div>
                <div class="mt-3">{{ $done->links() }}</div>
            </details>
        @endif
        @endif
    </div>

    @if ($selected)
        <aside class="card ppanel" aria-label="{{ $selected->title }}">
            <div class="card-header d-flex align-items-start gap-2">
                <div class="flex-grow-1 min-w-0">
                    <h2 class="h5 fw-bold mb-0 text-break">{{ $selected->title }}</h2>
                    <div class="small text-secondary">{{ $selected->company->trade_name }} · <a href="{{ route('tickets.show', $selected) }}">{{ $selected->number }}</a></div>
                    @can('attend', $selected)
                        <form method="post" action="{{ route('projects.items.priority', [$project, $selected]) }}" class="mt-2">
                            @csrf
                            <select class="form-select form-select-sm" name="priority" aria-label="Importância" data-autosubmit>
                                @foreach (\App\Enums\TicketPriority::cases() as $priority)<option value="{{ $priority->value }}" @selected($selected->priority === $priority)>Importância: {{ $priority->label() }}</option>@endforeach
                            </select>
                        </form>
                    @endcan
                    @if (! $project->company_id && auth()->user()->can('attend', $selected))
                        <form method="post" action="{{ route('projects.items.company', [$project, $selected]) }}" class="mt-2">
                            @csrf
                            <select class="form-select form-select-sm" name="company_id" aria-label="Loja" data-autosubmit>
                                @unless ($companies->contains('id', $selected->company_id))<option value="" selected disabled>{{ $selected->company->trade_name }}</option>@endunless
                                @foreach ($companies as $company)<option value="{{ $company->id }}" @selected($company->id === $selected->company_id)>{{ $company->trade_name }}</option>@endforeach
                            </select>
                        </form>
                    @endif
                </div>
                @can('manage-platform')<a class="btn btn-sm btn-outline-secondary" href="{{ route('access.ticket', $selected) }}"><i class="bi bi-person-lock"></i> Acesso</a>@endcan
                <a class="btn-close" href="{{ request()->fullUrlWithQuery(['item' => null]) }}" aria-label="Fechar"></a>
            </div>
            <div class="ppanel-body" data-scroll-end>
                @if (trim((string) $selected->description) !== '' || $photos->isNotEmpty())
                    <div class="pentry border-bottom pb-3">
                        <div class="small fw-bold text-secondary mb-1">Descrição</div>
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
                    <p class="text-secondary small mb-0">Nenhum registro ainda. Escreva o primeiro abaixo.</p>
                @endforelse
            </div>
            @can('attend', $selected)
                <form method="post" action="{{ route('projects.items.register', [$project, $selected]) }}" enctype="multipart/form-data" class="card-footer d-flex flex-column gap-2">
                    @csrf
                    <textarea class="form-control" name="body" rows="2" maxlength="10000" placeholder="Registrar atividade (Ctrl+Enter envia)" aria-label="Registrar atividade" data-submit-ctrl-enter>{{ old('body') }}</textarea>
                    @include('tickets.photo-input', ['id' => 'item-photos'])
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="small text-secondary"><i class="bi bi-{{ $project->visible_to_stores ? 'eye' : 'lock' }}"></i> {{ $project->visible_to_stores ? 'A loja deste item vê o registro' : 'Só a equipe vê' }}</span>
                        <button class="btn btn-primary"><i class="bi bi-send"></i> Registrar</button>
                    </div>
                </form>
            @endcan
        </aside>
    @endif
</div>
<meta name="list-token" content="{{ csrf_token() }}">
@endsection
