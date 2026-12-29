@extends('layouts.app')
@section('title', 'Auditoria')

@section('content')
@php($names = [
    'auth.login' => 'Entrou', 'auth.logout' => 'Saiu', 'auth.failed' => 'Senha recusada', 'auth.blocked' => 'Bloqueio por tentativas',
    'auth.password_changed' => 'Trocou a senha', 'auth.password_reset' => 'Redefiniu a senha',
    'company.created' => 'Cadastrou empresa', 'company.updated' => 'Alterou empresa',
    'user.created' => 'Cadastrou usuário', 'user.updated' => 'Alterou usuário',
    'equipment.created' => 'Cadastrou equipamento', 'equipment.updated' => 'Alterou equipamento',
    'membership.saved' => 'Salvou vínculo', 'membership.removed' => 'Removeu vínculo',
])
<h1 class="page-title mb-3">Auditoria</h1>

<form method="get" class="mb-3">
    <select class="form-select" style="max-width: 320px" name="evento" aria-label="Tipo de evento" data-autosubmit>
        <option value="">Todos os eventos</option>
        @foreach ($events as $option)<option value="{{ $option }}" @selected($event === $option)>{{ $names[$option] ?? $option }}</option>@endforeach
    </select>
</form>

<div class="card"><div class="table-responsive">
    <table class="table mb-0 small">
        <thead><tr><th class="ps-3">Quando</th><th>Quem</th><th>O que</th><th>Empresa</th><th>Detalhes</th><th>IP</th></tr></thead>
        <tbody>
            @forelse ($logs as $log)
                <tr>
                    <td class="ps-3 text-nowrap">{{ $log->created_at->timezone(config('ideiadesk.timezone'))->format('d/m/Y H:i:s') }}</td>
                    <td>{{ $log->user?->name ?? '—' }}</td>
                    <td>{{ $names[$log->event] ?? $log->event }}</td>
                    <td>{{ $log->company?->trade_name ?? '—' }}</td>
                    <td class="text-secondary text-break" style="max-width: 320px">{{ collect($log->changes)->map(fn ($v, $k) => $k.': '.(is_scalar($v) ? $v : json_encode($v, JSON_UNESCAPED_UNICODE)))->join(' · ') ?: '—' }}</td>
                    <td>{{ $log->ip }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-secondary py-4">Nenhum registro.</td></tr>
            @endforelse
        </tbody>
    </table>
</div></div>
<div class="mt-3">{{ $logs->links() }}</div>
@endsection
