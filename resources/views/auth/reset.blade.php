@extends('layouts.guest')
@section('title', 'Nova senha')

@section('content')
<h2 class="h4 fw-bold">Criar nova senha</h2>
<p class="text-secondary">Pelo menos 8 caracteres, com maiúscula, minúscula, número e símbolo.</p>
<form method="post" action="{{ route('password.update') }}">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <div class="mb-3">@include('partials.field', ['name' => 'email', 'label' => 'E-mail', 'type' => 'email', 'value' => $email, 'required' => true])</div>
    <div class="mb-3">@include('partials.field', ['name' => 'password', 'label' => 'Nova senha', 'type' => 'password', 'autocomplete' => 'new-password', 'required' => true])</div>
    <div class="mb-3">@include('partials.field', ['name' => 'password_confirmation', 'label' => 'Repita a nova senha', 'type' => 'password', 'autocomplete' => 'new-password', 'required' => true])</div>
    <button class="btn btn-primary w-100" type="submit">Salvar senha</button>
</form>
@endsection
