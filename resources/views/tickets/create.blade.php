@extends('layouts.app')
@section('title', 'Novo chamado')

@section('content')
<h1 class="page-title mb-3">Novo chamado</h1>

<form method="post" action="{{ route('tickets.store') }}" enctype="multipart/form-data" class="card" style="max-width: 720px">
    @csrf
    <div class="card-body d-flex flex-column gap-3">
        @if ($companies->count() > 1)
            <div>
                <label class="form-label" for="company_id">Loja</label>
                <select class="form-select" id="company_id" name="company_id" required>
                    <option value="">Escolha a loja</option>
                    @foreach ($companies as $company)<option value="{{ $company->id }}" @selected((int) old('company_id', $selected) === $company->id)>{{ $company->trade_name }}</option>@endforeach
                </select>
            </div>
        @else
            <input type="hidden" name="company_id" value="{{ $companies->first()->id }}">
        @endif

        @if ($equipment->isNotEmpty())
            <div>
                <label class="form-label" for="equipment_id">Qual equipamento? (opcional)</label>
                <select class="form-select" id="equipment_id" name="equipment_id">
                    <option value="">Não sei / não se aplica</option>
                    @foreach ($companies as $company)
                        @if ($equipment->has($company->id))
                            <optgroup label="{{ $company->trade_name }}">
                                @foreach ($equipment[$company->id] as $item)<option value="{{ $item->id }}" @selected((int) old('equipment_id') === $item->id)>{{ $item->name }}{{ $item->sector ? ' · '.$item->sector : '' }}</option>@endforeach
                            </optgroup>
                        @endif
                    @endforeach
                </select>
            </div>
        @endif
        <div>
            <label class="form-label" for="category_id">Categoria</label>
            <select class="form-select" id="category_id" name="category_id">
                <option value="">Escolha (opcional)</option>
                @foreach ($categories as $category)<option value="{{ $category->id }}" @selected((int) old('category_id') === $category->id)>{{ $category->name }}</option>@endforeach
            </select>
        </div>
        <div>
            <label class="form-label" for="title">Título</label>
            <input class="form-control form-control-lg @error('title') is-invalid @enderror" id="title" name="title" value="{{ old('title') }}" maxlength="180" placeholder="Ex.: Impressora do caixa não imprime" required autofocus>
        </div>
        <div>
            <label class="form-label" for="description">Descrição</label>
            <textarea class="form-control @error('description') is-invalid @enderror" id="description" name="description" rows="6" placeholder="O que aconteceu? Desde quando? Apareceu alguma mensagem?" required>{{ old('description') }}</textarea>
        </div>
        <div>
            @include('tickets.photo-input', ['id' => 'photos'])
        </div>
        <fieldset>
            <legend class="form-label">É urgente?</legend>
            <div class="urgency">
                <input class="btn-check" type="radio" name="urgent" id="urgent-no" value="0" @checked(old('urgent', '0') === '0')>
                <label class="btn btn-outline-secondary" for="urgent-no">Não, pode seguir a fila</label>
                <input class="btn-check" type="radio" name="urgent" id="urgent-yes" value="1" @checked(old('urgent') === '1')>
                <label class="btn btn-outline-danger" for="urgent-yes"><i class="bi bi-exclamation-triangle"></i> Sim, é urgente</label>
            </div>
        </fieldset>
        <div class="d-flex gap-2">
            <button class="btn btn-primary btn-lg" type="submit">Enviar chamado</button>
            <a class="btn btn-outline-secondary btn-lg" href="{{ route('tickets.index') }}">Cancelar</a>
        </div>
    </div>
</form>
@endsection
