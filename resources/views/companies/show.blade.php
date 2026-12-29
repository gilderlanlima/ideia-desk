@extends('layouts.app')
@section('title', $company->trade_name)

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="d-flex align-items-center gap-3">
        @if ($company->logo_path)<img class="logo-box" src="{{ route('companies.logo', $company) }}" alt="Logotipo de {{ $company->trade_name }}">@endif
        <div><h1 class="page-title">{{ $company->trade_name }}</h1><div class="text-secondary">{{ $company->legal_name }}</div></div>
        <span class="badge {{ $company->is_active ? 'badge-soft' : 'badge-off' }}">{{ $company->is_active ? 'Ativa' : 'Inativa' }}</span>
    </div>
    @can('manage-platform')
        <a class="btn btn-outline-primary" href="{{ route('companies.edit', $company) }}"><i class="bi bi-pencil"></i> Editar</a>
    @endcan
</div>

<div class="card mb-3"><div class="card-body row g-3">
    @foreach ([
        'CNPJ' => $company->formatted_cnpj,
        'Inscrição estadual' => $company->state_registration,
        'Gerente' => $company->manager_name,
        'Regime tributário' => $company->tax_regime,
        'Loja' => $company->unit_label,
        'Bandeira' => $company->brand,
        'Código' => $company->code,
        'Telefone' => $company->phone,
        'E-mail' => $company->email,
        'Endereço' => collect([$company->street, $company->number, $company->complement, $company->district, $company->city, $company->state])->filter()->join(', '),
    ] as $label => $value)
        <div class="col-md-6"><div class="form-label text-secondary">{{ $label }}</div>{{ $value ?: '—' }}</div>
    @endforeach
</div></div>

@if ($members !== null)
    <h2 class="h6 fw-bold">Usuários vinculados</h2>
    <div class="card"><div class="table-responsive">
        <table class="table mb-0">
            <thead><tr><th class="ps-3">Nome</th><th>E-mail</th><th>Perfil</th></tr></thead>
            <tbody>
                @forelse ($members as $member)
                    <tr>
                        <td class="ps-3">@can('manage-platform')<a href="{{ route('users.edit', $member->user) }}">{{ $member->user->name }}</a>@else{{ $member->user->name }}@endcan</td>
                        <td>{{ $member->user->email }}</td>
                        <td><span class="badge badge-soft">{{ $member->role->name }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="text-secondary text-center py-4">Nenhum usuário vinculado a esta empresa.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div></div>
@endif
@endsection
