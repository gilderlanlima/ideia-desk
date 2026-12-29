@extends('layouts.app')
@section('title', $user->exists ? 'Editar usuário' : 'Novo usuário')

@section('content')
<h1 class="page-title mb-3">{{ $user->exists ? 'Editar '.$user->name : 'Novo usuário' }}</h1>

<form method="post" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}" class="card mb-3">
    @csrf
    @if ($user->exists) @method('put') @endif
    <div class="card-body row g-3">
        <div class="col-md-5">@include('partials.field', ['name' => 'name', 'label' => 'Nome', 'value' => $user->name, 'required' => true])</div>
        <div class="col-md-4">@include('partials.field', ['name' => 'email', 'label' => 'E-mail', 'value' => $user->email, 'type' => 'email', 'required' => true, 'autocomplete' => 'off'])</div>
        <div class="col-md-3">@include('partials.field', ['name' => 'phone', 'label' => 'Telefone', 'value' => $user->phone, 'type' => 'tel'])</div>
        <div class="col-md-6">@include('partials.field', ['name' => 'password', 'label' => $user->exists ? 'Nova senha (deixe em branco para manter)' : 'Senha', 'type' => 'password', 'autocomplete' => 'new-password', 'required' => ! $user->exists])
            <div class="form-text">Pelo menos 8 caracteres, com maiúscula, minúscula, número e símbolo.</div></div>
        <div class="col-md-6">@include('partials.field', ['name' => 'password_confirmation', 'label' => 'Repita a senha', 'type' => 'password', 'autocomplete' => 'new-password', 'required' => ! $user->exists])</div>
        @unless ($user->exists)
            <div class="col-md-6">
                <label class="form-label" for="company_id">Empresa</label>
                <select class="form-select" name="company_id" id="company_id">
                    <option value="">Vincular depois</option>
                    @foreach ($companies as $company)<option value="{{ $company->id }}" @selected((int) old('company_id') === $company->id)>{{ $company->unit_label }} {{ $company->trade_name }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="role_id">Perfil nessa empresa</label>
                <select class="form-select" name="role_id" id="role_id">
                    @foreach ($roles as $role)<option value="{{ $role->id }}" @selected(old('role_id') ? (int) old('role_id') === $role->id : $role->key === 'requester')>{{ $role->name }}</option>@endforeach
                </select>
            </div>
        @endunless
        <div class="col-12">
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" @checked(old('is_active', $user->is_active))>
                <label class="form-check-label" for="is_active">Conta ativa</label>
            </div>
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" role="switch" id="is_master" name="is_master" value="1" @checked(old('is_master', $user->is_master))>
                <label class="form-check-label" for="is_master">Administrador master (acesso a todas as empresas e configurações)</label>
            </div>
        </div>
        <div class="col-12 d-flex gap-2">
            <button class="btn btn-primary" type="submit">Salvar usuário</button>
            <a class="btn btn-outline-secondary" href="{{ route('users.index') }}">Voltar</a>
        </div>
    </div>
</form>

@if ($user->exists)
    <h2 class="h6 fw-bold">Empresas deste usuário</h2>
    <div class="card mb-3"><div class="table-responsive">
        <table class="table mb-0">
            <thead><tr><th class="ps-3">Empresa</th><th>Perfil</th><th>Chamados que vê</th><th>Permissões extras</th><th></th></tr></thead>
            <tbody>
                @forelse ($user->memberships as $membership)
                    <tr>
                        <td class="ps-3">{{ $membership->company->trade_name }}</td>
                        <td>{{ $membership->role->name }}</td>
                        <td>{{ $membership->role->key !== 'requester' ? 'Conforme o perfil' : ($membership->ticket_scope === 'company' ? 'Todos da empresa' : 'Só os próprios') }}</td>
                        <td>{{ $membership->extraPermissions->pluck('name')->join(', ') ?: '—' }}</td>
                        <td class="text-end pe-3">
                            <form method="post" action="{{ route('memberships.destroy', [$user, $membership]) }}" data-confirm="Remover o acesso a {{ $membership->company->trade_name }}?">
                                @csrf @method('delete')
                                <button class="btn btn-sm btn-outline-danger" type="submit">Remover</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-secondary text-center py-4">Sem vínculo: este usuário não vê nenhuma empresa.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div></div>

    <form method="post" action="{{ route('memberships.store', $user) }}" class="card">
        @csrf
        <div class="card-body row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label" for="company_id">Empresa</label>
                <select class="form-select" name="company_id" id="company_id" required>
                    <option value="">Escolha</option>
                    @foreach ($companies as $company)<option value="{{ $company->id }}">{{ $company->unit_label }} {{ $company->trade_name }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="role_id">Perfil</label>
                <select class="form-select" name="role_id" id="role_id" required>
                    @foreach ($roles as $role)<option value="{{ $role->id }}" @selected($role->key === 'requester')>{{ $role->name }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="ticket_scope">Solicitante vê</label>
                <select class="form-select" name="ticket_scope" id="ticket_scope">
                    <option value="own">Só os próprios chamados</option>
                    <option value="company">Todos da empresa</option>
                </select>
            </div>
            <div class="col-md-2"><button class="btn btn-primary w-100" type="submit">Vincular</button></div>
            @foreach ($grantable as $permission)
                <div class="col-12"><div class="form-check">
                    <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $permission->id }}" id="perm{{ $permission->id }}">
                    <label class="form-check-label" for="perm{{ $permission->id }}">Permissão extra: {{ $permission->name }}</label>
                </div></div>
            @endforeach
            <div class="col-12 form-text">Escolher uma empresa já vinculada substitui o perfil e as permissões dela.</div>
        </div>
    </form>
@endif
@endsection
