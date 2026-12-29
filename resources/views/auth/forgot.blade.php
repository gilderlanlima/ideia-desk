@extends('layouts.guest')
@section('title', 'Recuperar senha')

@section('content')
<h2 class="h4 fw-bold">Recuperar senha</h2>
<p class="text-secondary">Informe seu e-mail para receber o link de redefinição.</p>
<form method="post" action="{{ route('password.email') }}">
    @csrf
    <div class="mb-3">@include('partials.field', ['name' => 'email', 'label' => 'E-mail', 'type' => 'email', 'required' => true])</div>
    @include('partials.turnstile')
    <button class="btn btn-primary w-100" type="submit">Enviar link</button>
</form>
<a class="d-inline-block mt-3" href="{{ route('login') }}">Voltar para a entrada</a>
@endsection
