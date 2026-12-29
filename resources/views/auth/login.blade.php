@extends('layouts.guest')
@section('title', 'Entrar')

@section('content')
<h2 class="h4 fw-bold mb-4">Entrar</h2>
<form method="post" action="{{ route('login') }}" novalidate>
    @csrf
    <div class="mb-3">
        <label class="form-label" for="email">E-mail</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" class="form-control" autocomplete="username" required autofocus>
    </div>
    <div class="mb-3">
        <label class="form-label" for="password">Senha</label>
        <input id="password" name="password" type="password" class="form-control" autocomplete="current-password" required>
    </div>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="remember" value="1" id="remember">
            <label class="form-check-label" for="remember">Manter conectado</label>
        </div>
        <a href="{{ route('password.request') }}">Esqueci a senha</a>
    </div>
    @include('partials.turnstile')
    <button class="btn btn-primary w-100" type="submit">Entrar</button>
</form>
@endsection
