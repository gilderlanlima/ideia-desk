<div class="card mt-3"><div class="card-body">
    <h2 class="h6 fw-bold">Verificação em duas etapas
        <span class="badge {{ $user->two_factor_confirmed_at ? 'badge-soft' : 'badge-off' }} ms-1">{{ $user->two_factor_confirmed_at ? 'Ligada' : 'Desligada' }}</span></h2>

    @if (session('recovery_codes'))
        <div class="alert alert-warning">
            <strong>Guarde estes códigos agora.</strong> Eles aparecem só uma vez e servem se você perder o celular.
            <div class="row mt-2 font-monospace">@foreach (session('recovery_codes') as $recovery)<div class="col-6">{{ $recovery }}</div>@endforeach</div>
        </div>
    @endif

    @if ($user->two_factor_confirmed_at)
        <form method="post" action="{{ route('two-factor.disable') }}">
            @csrf @method('delete')
            <div class="mb-2">@include('partials.field', ['name' => 'current_password', 'label' => 'Sua senha', 'type' => 'password', 'required' => true, 'autocomplete' => 'current-password', 'id' => 'password-2fa'])</div>
            <button class="btn btn-outline-danger">Desligar</button>
        </form>
    @elseif ($user->two_factor_secret)
        <p class="text-secondary">Leia o QR Code com o Google Authenticator ou Microsoft Authenticator e digite o código que aparecer.</p>
        <div class="bg-white d-inline-block p-2 rounded">{!! app(\App\Services\TwoFactor::class)->qrSvg($user, $user->two_factor_secret) !!}</div>
        <p class="small text-secondary mt-2">Sem câmera? Digite a chave: <code>{{ $user->two_factor_secret }}</code></p>
        <form method="post" action="{{ route('two-factor.confirm') }}" class="d-flex gap-2 align-items-start" style="max-width: 320px">
            @csrf
            <div class="flex-grow-1"><input class="form-control @error('code') is-invalid @enderror" name="code" inputmode="numeric" autocomplete="one-time-code" placeholder="000000" aria-label="Código" required>@error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <button class="btn btn-primary">Ligar</button>
        </form>
    @else
        <p class="text-secondary">Além da senha, o login passa a pedir um código do seu celular.</p>
        <form method="post" action="{{ route('two-factor.enable') }}">
            @csrf
            <div class="mb-2">@include('partials.field', ['name' => 'current_password', 'label' => 'Sua senha', 'type' => 'password', 'required' => true, 'autocomplete' => 'current-password'])</div>
            <button class="btn btn-outline-primary">Configurar</button>
        </form>
    @endif
</div></div>
