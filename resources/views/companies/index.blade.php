@extends('layouts.app')
@section('title', 'Empresas')

@section('content')
<div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
    <h1 class="page-title">Empresas</h1>
    @can('manage-platform')
        <a class="btn btn-primary" href="{{ route('companies.create') }}"><i class="bi bi-plus-lg"></i> Nova empresa</a>
    @endcan
</div>

<form class="d-flex gap-2 mb-3" method="get" role="search">
    <input class="form-control" style="max-width: 360px" type="search" name="q" value="{{ $search }}" placeholder="Nome, CNPJ, loja, bandeira ou código" aria-label="Buscar empresa">
    <button class="btn btn-outline-primary">Buscar</button>
</form>

<div class="card"><div class="table-responsive">
    <table class="table table-hover mb-0">
        <thead><tr><th class="ps-3">Empresa</th><th>Loja</th><th>Bandeira</th><th>Código</th><th>CNPJ</th><th>Cidade</th><th>Usuários</th><th>Situação</th></tr></thead>
        <tbody>
            @forelse ($companies as $company)
                <tr>
                    <td class="ps-3"><a class="fw-semibold" href="{{ route('companies.show', $company) }}">{{ $company->trade_name }}</a><div class="small text-secondary">{{ $company->legal_name }}</div></td>
                    <td class="text-nowrap">{{ $company->unit_label ?? '—' }}</td>
                    <td>{{ $company->brand ?? '—' }}</td>
                    <td>{{ $company->code ?? '—' }}</td>
                    <td class="text-nowrap">{{ $company->formatted_cnpj ?? '—' }}</td>
                    <td>{{ $company->city ? $company->city.($company->state ? '/'.$company->state : '') : '—' }}</td>
                    <td>{{ $company->memberships_count }}</td>
                    <td><span class="badge {{ $company->is_active ? 'badge-soft' : 'badge-off' }}">{{ $company->is_active ? 'Ativa' : 'Inativa' }}</span></td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-secondary py-4">{{ $search !== '' ? 'Nenhuma empresa encontrada para essa busca.' : 'Nenhuma empresa cadastrada.' }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div></div>
<div class="mt-3">{{ $companies->links() }}</div>
@endsection
