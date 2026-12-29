@extends('layouts.app')
@section('title', $equipment->name)

@section('content')
<a class="small text-decoration-none" href="{{ route('equipment.index') }}"><i class="bi bi-arrow-left"></i> Equipamentos</a>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 my-2">
    <h1 class="page-title"><i class="bi bi-{{ $equipment->icon() }} me-2" aria-hidden="true"></i>{{ $equipment->name }}</h1>
    @can('update', $equipment)<a class="btn btn-outline-primary" href="{{ route('equipment.edit', $equipment) }}"><i class="bi bi-pencil"></i> Editar</a>@endcan
</div>

<div class="card mb-3"><div class="card-body">
    <dl class="ticket-facts">
        @can('update', $equipment)
            <dt>AnyDesk</dt><dd>@include('equipment.remote', ['tool' => 'anydesk', 'code' => $equipment->anydesk])</dd>
            <dt>TeamViewer</dt><dd>@include('equipment.remote', ['tool' => 'teamviewer', 'code' => $equipment->teamviewer])</dd>
        @endcan
        @foreach ([
            'Loja' => $equipment->company->trade_name, 'Tipo' => $equipment->typeLabel(), 'Situação' => \App\Models\Equipment::STATUSES[$equipment->status],
            'Setor' => $equipment->sector, 'Quem usa' => $equipment->user_name, 'Marca e modelo' => trim($equipment->brand.' '.$equipment->model),
            'Número de série' => $equipment->serial, 'Patrimônio' => $equipment->asset_tag, 'Sistema' => $equipment->os, 'IP' => $equipment->ip,
            'Compra' => $equipment->purchased_at?->format('d/m/Y'), 'Garantia até' => $equipment->warranty_until?->format('d/m/Y'), 'Observações' => $equipment->notes,
        ] as $label => $value)
            @if ($value)<dt>{{ $label }}</dt><dd class="pre-line">{{ $value }}</dd>@endif
        @endforeach
    </dl>
</div></div>

<h2 class="h6 fw-bold">Chamados deste equipamento</h2>
@include('tickets.list', ['empty' => 'Nenhum chamado para este equipamento.'])
@endsection
