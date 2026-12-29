@extends('layouts.app')
@section('title', 'Equipamentos')

@section('content')
<div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
    <h1 class="page-title">Equipamentos</h1>
    @if ($canCreate)<a class="btn btn-primary" href="{{ route('equipment.create') }}"><i class="bi bi-plus-lg"></i> Novo equipamento</a>@endif
</div>

<div class="type-tiles mb-3">
    @foreach (\App\Models\Equipment::TYPES as $key => [$label, $icon])
        @if (($byType[$key] ?? 0) > 0)
            <a @class(['card', 'active' => $type === $key]) href="{{ route('equipment.index', ['tipo' => $type === $key ? null : $key]) }}">
                <i class="bi bi-{{ $icon }}" aria-hidden="true"></i><strong>{{ $byType[$key] }}</strong><span>{{ $label }}</span>
            </a>
        @endif
    @endforeach
</div>

<form class="d-flex gap-2 mb-3" method="get" role="search">
    @if ($type)<input type="hidden" name="tipo" value="{{ $type }}">@endif
    <input class="form-control" style="max-width: 420px" type="search" name="q" value="{{ $search }}" placeholder="Nome, série, patrimônio, AnyDesk ou TeamViewer" aria-label="Buscar equipamento">
    <button class="btn btn-outline-primary">Buscar</button>
</form>

<div class="card"><div class="table-responsive">
    <table class="table table-hover mb-0">
        <thead><tr><th class="ps-3">Equipamento</th><th>Loja</th><th>Setor / usuário</th><th>AnyDesk</th><th>TeamViewer</th><th>Situação</th></tr></thead>
        <tbody>
            @forelse ($items as $item)
                <tr>
                    <td class="ps-3 text-nowrap"><i class="bi bi-{{ $item->icon() }} me-2" aria-hidden="true"></i><a class="fw-semibold" href="{{ route('equipment.show', $item) }}">{{ $item->name }}</a>
                        <div class="small text-secondary">{{ $item->typeLabel() }} {{ $item->brand }} {{ $item->model }}</div></td>
                    <td>{{ $item->company->trade_name }}</td>
                    <td>{{ collect([$item->sector, $item->user_name])->filter()->join(' · ') ?: '—' }}</td>
                    <td class="text-nowrap">@can('update', $item) @include('equipment.remote', ['tool' => 'anydesk', 'code' => $item->anydesk]) @else — @endcan</td>
                    <td class="text-nowrap">@can('update', $item) @include('equipment.remote', ['tool' => 'teamviewer', 'code' => $item->teamviewer]) @else — @endcan</td>
                    <td><span class="badge {{ $item->status === 'em_uso' ? 'badge-soft' : 'badge-off' }}">{{ \App\Models\Equipment::STATUSES[$item->status] }}</span></td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-secondary py-4">{{ $search !== '' || $type ? 'Nenhum equipamento encontrado.' : 'Nenhum equipamento cadastrado. Comece pelo botão Novo equipamento.' }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div></div>
<div class="mt-3">{{ $items->links() }}</div>
@endsection
