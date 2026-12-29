@extends('layouts.guest')
@section('title', 'Verificação')

@section('content')
<h2 class="h4 fw-bold">Verificação em duas etapas</h2>
<p class="text-secondary">Digite o código do aplicativo autenticador ou um código de recuperação.</p>
<form method="post" action="{{ route('two-factor.verify') }}">
    @csrf
    <div class="mb-3">@include('partials.field', ['name' => 'code', 'label' => 'Código', 'type' => 'text', 'required' => true, 'autocomplete' => 'one-time-code'])</div>
    <button class="btn btn-primary w-100" type="submit">Confirmar</button>
</form>
<a class="d-inline-block mt-3" href="{{ route('login') }}">Voltar</a>
@endsection
