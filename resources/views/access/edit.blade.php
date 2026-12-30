@extends('layouts.app')
@section('title', 'Acesso')

@section('content')
<a class="small text-decoration-none" href="{{ $back }}"><i class="bi bi-arrow-left"></i> Voltar</a>
<h1 class="h4 fw-bold my-2">Quem tem acesso</h1>
<p class="text-secondary">{{ $title }}. Marcando alguém, só os marcados (e o administrador) passam a ter acesso. Sem ninguém marcado, vale a regra de sempre.</p>
<form method="post" action="{{ $action }}" style="max-width: 40rem">
    @csrf
    @foreach (['groups' => ['Grupos', $groups, $groupLevels], 'users' => ['Usuários', $users, $userLevels]] as $field => [$label, $list, $levels])
        <div class="card mb-3"><div class="card-body">
            <h2 class="h6 fw-bold">{{ $label }}</h2>
            @forelse ($list as $row)
                <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                    <label class="min-w-0 text-truncate" for="{{ $field }}-{{ $row->id }}">{{ $row->name }}@if ($field === 'groups') <span class="small text-secondary">· {{ $row->users_count }} pessoas</span>@endif</label>
                    <select class="form-select form-select-sm w-auto" id="{{ $field }}-{{ $row->id }}" name="{{ $field }}[{{ $row->id }}]">
                        <option value="">Sem marcação</option>
                        @foreach (\App\Support\Access::LEVELS as $value => $text)<option value="{{ $value }}" @selected(($levels[$row->id] ?? '') === $value)>{{ $text }}</option>@endforeach
                    </select>
                </div>
            @empty
                <p class="text-secondary small mb-0">{{ $field === 'groups' ? 'Nenhum grupo criado ainda.' : 'Nenhum usuário.' }}</p>
            @endforelse
            @if ($field === 'groups')<a class="small" href="{{ route('groups.index') }}">Criar ou editar grupos</a>@endif
        </div></div>
    @endforeach
    <button class="btn btn-primary">Salvar acesso</button>
</form>
@endsection
