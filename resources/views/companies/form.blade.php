@extends('layouts.app')
@section('title', $company->exists ? 'Editar empresa' : 'Nova empresa')

@section('content')
<h1 class="page-title mb-3">{{ $company->exists ? 'Editar '.$company->trade_name : 'Nova empresa' }}</h1>

<form method="post" enctype="multipart/form-data" action="{{ $company->exists ? route('companies.update', $company) : route('companies.store') }}">
    @csrf
    @if ($company->exists) @method('put') @endif

    <div class="card mb-3"><div class="card-body row g-3">
        <h2 class="h6 fw-bold mb-0">Identificação</h2>
        <div class="col-md-6">@include('partials.field', ['name' => 'trade_name', 'label' => 'Nome fantasia', 'value' => $company->trade_name, 'required' => true])</div>
        <div class="col-md-6">@include('partials.field', ['name' => 'legal_name', 'label' => 'Razão social', 'value' => $company->legal_name, 'required' => true])</div>
        <div class="col-md-3">@include('partials.field', ['name' => 'unit_label', 'label' => 'Loja', 'value' => $company->unit_label])</div>
        <div class="col-md-3">@include('partials.field', ['name' => 'brand', 'label' => 'Bandeira', 'value' => $company->brand])</div>
        <div class="col-md-3">@include('partials.field', ['name' => 'code', 'label' => 'Código', 'value' => $company->code])</div>
        <div class="col-md-3">
            <label class="form-label" for="tax_regime">Regime tributário</label>
            <select class="form-select" id="tax_regime" name="tax_regime">
                <option value="">Não informado</option>
                @foreach (\App\Models\Company::TAX_REGIMES as $regime)
                    <option value="{{ $regime }}" @selected(old('tax_regime', $company->tax_regime) === $regime)>{{ $regime }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-6">@include('partials.field', ['name' => 'manager_name', 'label' => 'Gerente', 'value' => $company->manager_name])</div>
        <div class="col-md-6">@include('partials.field', ['name' => 'state_registration', 'label' => 'Inscrição estadual', 'value' => $company->state_registration])</div>
        <div class="col-md-4">@include('partials.field', ['name' => 'cnpj', 'label' => 'CNPJ', 'value' => $company->formatted_cnpj])</div>
        <div class="col-md-4">@include('partials.field', ['name' => 'phone', 'label' => 'Telefone', 'value' => $company->phone, 'type' => 'tel'])</div>
        <div class="col-md-4">@include('partials.field', ['name' => 'email', 'label' => 'E-mail', 'value' => $company->email, 'type' => 'email'])</div>
    </div></div>

    <div class="card mb-3"><div class="card-body row g-3">
        <h2 class="h6 fw-bold mb-0">Endereço</h2>
        <div class="col-md-3">@include('partials.field', ['name' => 'zip_code', 'label' => 'CEP', 'value' => $company->zip_code])</div>
        <div class="col-md-7">@include('partials.field', ['name' => 'street', 'label' => 'Rua', 'value' => $company->street])</div>
        <div class="col-md-2">@include('partials.field', ['name' => 'number', 'label' => 'Número', 'value' => $company->number])</div>
        <div class="col-md-3">@include('partials.field', ['name' => 'complement', 'label' => 'Complemento', 'value' => $company->complement])</div>
        <div class="col-md-3">@include('partials.field', ['name' => 'district', 'label' => 'Bairro', 'value' => $company->district])</div>
        <div class="col-md-4">@include('partials.field', ['name' => 'city', 'label' => 'Cidade', 'value' => $company->city])</div>
        <div class="col-md-2">@include('partials.field', ['name' => 'state', 'label' => 'UF', 'value' => $company->state])</div>
    </div></div>

    <div class="card mb-3"><div class="card-body row g-3">
        <h2 class="h6 fw-bold mb-0">Configurações</h2>
        <div class="col-md-6">
            <label class="form-label" for="logo">Logotipo (PNG, JPG ou WebP, até 2 MB)</label>
            <input class="form-control @error('logo') is-invalid @enderror" type="file" id="logo" name="logo" accept="image/png,image/jpeg,image/webp">
        </div>
        <div class="col-md-6">
            <label class="form-label" for="timezone">Fuso horário</label>
            <select class="form-select" id="timezone" name="timezone">
                @foreach (timezone_identifiers_list(\DateTimeZone::PER_COUNTRY, 'BR') as $zone)
                    <option value="{{ $zone }}" @selected(old('timezone', $company->timezone) === $zone)>{{ str_replace(['America/', '_'], ['', ' '], $zone) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12"><div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" @checked(old('is_active', $company->is_active))>
            <label class="form-check-label" for="is_active">Empresa ativa (inativa bloqueia o acesso dos usuários dela)</label>
        </div></div>
    </div></div>

    <div class="d-flex gap-2">
        <button class="btn btn-primary" type="submit">Salvar empresa</button>
        <a class="btn btn-outline-secondary" href="{{ $company->exists ? route('companies.show', $company) : route('companies.index') }}">Cancelar</a>
    </div>
</form>
@endsection
