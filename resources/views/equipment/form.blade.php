@extends('layouts.app')
@section('title', $equipment->exists ? 'Editar equipamento' : 'Novo equipamento')

@section('content')
<h1 class="page-title mb-3">{{ $equipment->exists ? 'Editar '.$equipment->name : 'Novo equipamento' }}</h1>

<form method="post" action="{{ $equipment->exists ? route('equipment.update', $equipment) : route('equipment.store') }}">
    @csrf
    @if ($equipment->exists) @method('put') @endif

    <div class="card mb-3"><div class="card-body row g-3">
        <div class="col-md-5">
            <label class="form-label" for="company_id">Loja</label>
            <select class="form-select" id="company_id" name="company_id" required>
                @if ($companies->count() > 1)<option value="">Escolha a loja</option>@endif
                @foreach ($companies as $company)<option value="{{ $company->id }}" @selected((int) old('company_id', $equipment->company_id) === $company->id)>{{ $company->unit_label }} {{ $company->trade_name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="type">Tipo</label>
            <select class="form-select" id="type" name="type">
                @foreach (\App\Models\Equipment::TYPES as $key => [$label])<option value="{{ $key }}" @selected(old('type', $equipment->type) === $key)>{{ $label }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="status">Situação</label>
            <select class="form-select" id="status" name="status">
                @foreach (\App\Models\Equipment::STATUSES as $key => $label)<option value="{{ $key }}" @selected(old('status', $equipment->status) === $key)>{{ $label }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-5">@include('partials.field', ['name' => 'name', 'label' => 'Nome da máquina', 'value' => $equipment->name, 'required' => true])</div>
        <div class="col-md-3">@include('partials.field', ['name' => 'sector', 'label' => 'Setor (ex.: Caixa)', 'value' => $equipment->sector])</div>
        <div class="col-md-4">@include('partials.field', ['name' => 'user_name', 'label' => 'Quem usa', 'value' => $equipment->user_name])</div>
    </div></div>

    <div class="card mb-3"><div class="card-body row g-3">
        <h2 class="h6 fw-bold mb-0">Acesso remoto</h2>
        <div class="col-md-4">@include('partials.field', ['name' => 'anydesk', 'label' => 'Código AnyDesk', 'value' => $equipment->anydesk])</div>
        <div class="col-md-4">@include('partials.field', ['name' => 'teamviewer', 'label' => 'ID TeamViewer', 'value' => $equipment->teamviewer])</div>
        <div class="col-md-4">@include('partials.field', ['name' => 'ip', 'label' => 'IP na rede', 'value' => $equipment->ip])</div>
        <div class="col-12 form-text">Guarde só os códigos. Não anote senhas de acesso remoto aqui.</div>
    </div></div>

    <div class="card mb-3"><div class="card-body row g-3">
        <h2 class="h6 fw-bold mb-0">Detalhes</h2>
        <div class="col-md-3">@include('partials.field', ['name' => 'brand', 'label' => 'Marca', 'value' => $equipment->brand])</div>
        <div class="col-md-3">@include('partials.field', ['name' => 'model', 'label' => 'Modelo', 'value' => $equipment->model])</div>
        <div class="col-md-3">@include('partials.field', ['name' => 'serial', 'label' => 'Número de série', 'value' => $equipment->serial])</div>
        <div class="col-md-3">@include('partials.field', ['name' => 'asset_tag', 'label' => 'Patrimônio', 'value' => $equipment->asset_tag])</div>
        <div class="col-md-6">@include('partials.field', ['name' => 'os', 'label' => 'Sistema operacional', 'value' => $equipment->os])</div>
        <div class="col-md-3">@include('partials.field', ['name' => 'purchased_at', 'label' => 'Compra', 'type' => 'date', 'value' => $equipment->purchased_at?->format('Y-m-d')])</div>
        <div class="col-md-3">@include('partials.field', ['name' => 'warranty_until', 'label' => 'Garantia até', 'type' => 'date', 'value' => $equipment->warranty_until?->format('Y-m-d')])</div>
        <div class="col-12"><label class="form-label" for="notes">Observações</label><textarea class="form-control" id="notes" name="notes" rows="3">{{ old('notes', $equipment->notes) }}</textarea></div>
    </div></div>

    <div class="d-flex flex-wrap gap-2">
        <button class="btn btn-primary" type="submit">Salvar</button>
        @unless ($equipment->exists)<button class="btn btn-outline-primary" type="submit" name="another" value="1">Salvar e cadastrar outro</button>@endunless
        <a class="btn btn-outline-secondary" href="{{ $equipment->exists ? route('equipment.show', $equipment) : route('equipment.index') }}">Cancelar</a>
    </div>
</form>
@endsection
