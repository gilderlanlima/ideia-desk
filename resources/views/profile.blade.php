@extends('layouts.app')
@section('title', 'Minha conta')

@section('content')
<h1 class="page-title mb-3">Minha conta</h1>
<div class="row g-3">
    <div class="col-lg-5">
        <div class="card h-100"><div class="card-body">
            <h2 class="h6 fw-bold">{{ $user->name }}</h2>
            <p class="text-secondary mb-3">{{ $user->email }}</p>
            @if ($user->is_master)
                <span class="badge badge-soft">Administrador master</span>
            @else
                @forelse ($user->activeMemberships() as $membership)
                    <div class="mb-1">{{ $membership->company->trade_name }} <span class="badge badge-soft">{{ $membership->role->name }}</span></div>
                @empty
                    <p class="text-secondary mb-0">Nenhuma empresa vinculada.</p>
                @endforelse
            @endif
        </div></div>
    </div>
    <div class="col-lg-7">
        <div class="card"><div class="card-body">
            <h2 class="h6 fw-bold mb-3">Alterar senha</h2>
            <form method="post" action="{{ route('profile.password') }}">
                @csrf @method('put')
                <div class="mb-3">@include('partials.field', ['name' => 'current_password', 'label' => 'Senha atual', 'type' => 'password', 'autocomplete' => 'current-password', 'required' => true])</div>
                <div class="mb-3">@include('partials.field', ['name' => 'password', 'label' => 'Nova senha', 'type' => 'password', 'autocomplete' => 'new-password', 'required' => true])</div>
                <div class="mb-3">@include('partials.field', ['name' => 'password_confirmation', 'label' => 'Repita a nova senha', 'type' => 'password', 'autocomplete' => 'new-password', 'required' => true])</div>
                <button class="btn btn-primary" type="submit">Alterar senha</button>
            </form>
        </div></div>
        @include('partials.two-factor')
    </div>
</div>
@endsection
