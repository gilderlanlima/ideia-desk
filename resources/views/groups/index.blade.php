@extends('layouts.app')
@section('title', 'Grupos')

@section('content')
<h1 class="h4 fw-bold mb-3">Grupos</h1>
<div class="row g-3">
    @foreach ($groups->concat([new \App\Models\UserGroup]) as $group)
        <div class="col-md-6"><div class="card h-100"><div class="card-body">
            <h2 class="h6 fw-bold">{{ $group->exists ? $group->name : 'Novo grupo' }}</h2>
            <form method="post" action="{{ $group->exists ? route('groups.update', $group) : route('groups.store') }}">
                @csrf
                <input class="form-control mb-2" name="name" value="{{ $group->name }}" placeholder="Nome do grupo" aria-label="Nome do grupo" maxlength="80" required>
                <div class="border rounded p-2 mb-2" style="max-height: 14rem; overflow-y: auto">
                    @foreach ($users as $user)
                        <label class="form-check mb-1"><input class="form-check-input" type="checkbox" name="users[]" value="{{ $user->id }}" @checked($group->exists && $group->users->contains($user))> <span class="form-check-label">{{ $user->name }}</span></label>
                    @endforeach
                </div>
                <button class="btn btn-primary btn-sm">{{ $group->exists ? 'Salvar' : 'Criar grupo' }}</button>
            </form>
            @if ($group->exists)
                <form method="post" action="{{ route('groups.destroy', $group) }}" class="mt-2">@csrf @method('delete')<button class="btn btn-link btn-sm text-danger p-0">Apagar grupo</button></form>
            @endif
        </div></div></div>
    @endforeach
</div>
@endsection
