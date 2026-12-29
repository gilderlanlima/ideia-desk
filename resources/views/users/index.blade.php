@extends('layouts.app')
@section('title', 'Usuários')

@section('content')
<div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
    <h1 class="page-title">Usuários</h1>
    @can('manage-platform')
        <a class="btn btn-primary" href="{{ route('users.create') }}"><i class="bi bi-person-plus"></i> Novo usuário</a>
    @endcan
</div>

<form class="d-flex gap-2 mb-3" method="get" role="search">
    <input class="form-control" style="max-width: 360px" type="search" name="q" value="{{ $search }}" placeholder="Nome ou e-mail" aria-label="Buscar usuário">
    <button class="btn btn-outline-primary">Buscar</button>
</form>

<div class="card"><div class="table-responsive">
    <table class="table table-hover mb-0">
        <thead><tr><th class="ps-3">Usuário</th><th>Empresas e perfis</th><th>Último acesso</th><th>Situação</th></tr></thead>
        <tbody>
            @forelse ($users as $user)
                <tr>
                    <td class="ps-3">
                        @can('manage-platform')<a class="fw-semibold" href="{{ route('users.edit', $user) }}">{{ $user->name }}</a>@else<span class="fw-semibold">{{ $user->name }}</span>@endcan
                        <div class="small text-secondary">{{ $user->email }}</div>
                    </td>
                    <td>
                        @if ($user->is_master)
                            <span class="badge badge-soft">Administrador master</span>
                        @else
                            @forelse ($user->memberships as $membership)
                                <div class="small">{{ $membership->company->trade_name }} · {{ $membership->role->name }}</div>
                            @empty
                                <span class="text-secondary">Sem vínculo</span>
                            @endforelse
                        @endif
                    </td>
                    <td class="text-nowrap">{{ $user->last_login_at?->timezone(config('ideiadesk.timezone'))->format('d/m/Y H:i') ?? 'Nunca' }}</td>
                    <td><span class="badge {{ $user->is_active ? 'badge-soft' : 'badge-off' }}">{{ $user->is_active ? 'Ativo' : 'Inativo' }}</span></td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center text-secondary py-4">Nenhum usuário encontrado.</td></tr>
            @endforelse
        </tbody>
    </table>
</div></div>
<div class="mt-3">{{ $users->links() }}</div>
@endsection
