@extends('layouts.base')

@section('body')
<div class="auth">
    <aside class="auth-side">
        <div class="brand">
            <span class="brand-mark"><i class="bi bi-check2-square"></i></span>
            <span><strong>Ideia Desk</strong><small>Uma solução {{ config('ideiadesk.owner') }}</small></span>
        </div>
        <div>
            <h1>Cada chamado, do pedido à solução.</h1>
            <p>Suporte técnico e atividades em um só lugar, com cada empresa vendo apenas o que é dela.</p>
        </div>
        <small class="opacity-50">Ideia Desk · Uma solução {{ config('ideiadesk.owner') }}</small>
    </aside>
    <main class="auth-form">
        @include('partials.theme-toggle', ['class' => 'auth-toggle'])
        <div>
            @include('partials.alerts')
            @yield('content')
            <p class="text-center text-secondary small mt-4 mb-0">Versão {{ config('ideiadesk.version') }}</p>
        </div>
    </main>
</div>
@endsection
