@extends('layouts.app')
@section('title', 'Configurações')

@section('content')
@php($s = \App\Support\Settings::class)
<h1 class="h4 fw-bold mb-3">Configurações</h1>
<div class="row g-3">
    <div class="col-xl-7">
        <form method="post" action="{{ route('settings.sla') }}" class="card mb-3">
            @csrf @method('put')
            <div class="card-body">
                <h2 class="h6 fw-bold">Horário de atendimento e prazos</h2>
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="form-label" for="work_start">Começa</label><input class="form-control" type="time" id="work_start" name="work_start" value="{{ $hours['start'] }}" required></div>
                    <div class="col-6"><label class="form-label" for="work_end">Termina</label><input class="form-control" type="time" id="work_end" name="work_end" value="{{ $hours['end'] }}" required></div>
                </div>
                <div class="d-flex flex-wrap gap-3 mb-3">
                    @foreach (['Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb', 'Dom'] as $i => $day)
                        <label class="form-check"><input class="form-check-input" type="checkbox" name="work_days[]" value="{{ $i + 1 }}" @checked(in_array($i + 1, $hours['days']))> {{ $day }}</label>
                    @endforeach
                </div>
                <div class="table-responsive"><table class="table mb-3">
                    <thead><tr><th>Prioridade</th><th>Responder em (horas úteis)</th><th>Resolver em (horas úteis)</th></tr></thead>
                    <tbody>
                    @foreach ($priorities as $p)
                        <tr><td>{{ $p->label() }}</td>
                            <td><input class="form-control" type="number" step="0.25" min="0.25" name="response[{{ $p->value }}]" value="{{ $policies[$p->value]->response_minutes / 60 }}" required></td>
                            <td><input class="form-control" type="number" step="0.25" min="0.25" name="resolve[{{ $p->value }}]" value="{{ $policies[$p->value]->resolve_minutes / 60 }}" required></td></tr>
                    @endforeach
                    </tbody>
                </table></div>
                <button class="btn btn-primary">Salvar prazos</button>
            </div>
        </form>

        <form method="post" action="{{ route('settings.mail') }}" class="card mb-3" autocomplete="off">
            @csrf @method('put')
            <div class="card-body">
                <h2 class="h6 fw-bold">E-mail</h2>
                <p class="text-secondary small">Com o envio configurado, os avisos e a recuperação de senha saem por e-mail. Com o recebimento, um e-mail de um usuário cadastrado abre ou responde chamado.</p>
                <div class="row g-2">
                    <div class="col-md-8"><label class="form-label">Servidor de envio (SMTP)</label><input class="form-control" name="smtp_host" value="{{ $s::get('smtp_host') }}" placeholder="smtp.seuprovedor.com"></div>
                    <div class="col-md-4"><label class="form-label">Porta</label><input class="form-control" type="number" name="smtp_port" value="{{ $s::get('smtp_port', '587') }}"></div>
                    <div class="col-md-6"><label class="form-label">Usuário</label><input class="form-control" name="smtp_user" value="{{ $s::get('smtp_user') }}" autocomplete="off"></div>
                    <div class="col-md-6"><label class="form-label">Senha</label><input class="form-control" type="password" name="smtp_password" autocomplete="new-password" placeholder="{{ $s::get('smtp_password') ? 'salva (deixe em branco para manter)' : '' }}"></div>
                    <div class="col-12"><label class="form-label">Remetente</label><input class="form-control" type="email" name="mail_from" value="{{ $s::get('mail_from') }}" placeholder="suporte@suaempresa.com.br"></div>
                    <div class="col-md-8"><label class="form-label">Servidor de recebimento (IMAP)</label><input class="form-control" name="imap_host" value="{{ $s::get('imap_host') }}" placeholder="imap.seuprovedor.com"></div>
                    <div class="col-md-4"><label class="form-label">Porta (SSL)</label><input class="form-control" type="number" name="imap_port" value="{{ $s::get('imap_port', '993') }}"></div>
                    <div class="col-md-6"><label class="form-label">Usuário</label><input class="form-control" name="imap_user" value="{{ $s::get('imap_user') }}" autocomplete="off"></div>
                    <div class="col-md-6"><label class="form-label">Senha</label><input class="form-control" type="password" name="imap_password" autocomplete="new-password" placeholder="{{ $s::get('imap_password') ? 'salva (deixe em branco para manter)' : '' }}"></div>
                </div>
                <div class="d-flex flex-wrap gap-2 mt-3">
                    <button class="btn btn-primary">Salvar e-mail</button>
                    <button class="btn btn-outline-secondary" formaction="{{ route('settings.mail.test') }}" formmethod="post" name="_method" value="POST">Enviar teste para mim</button>
                </div>
                @if ($emails->isNotEmpty())
                    <h3 class="h6 mt-3">Últimos e-mails recebidos</h3>
                    <ul class="small mb-0">@foreach ($emails as $mail)<li>{{ $mail->sender }} · {{ $mail->subject }} · <strong>{{ $mail->status }}</strong> {{ $mail->note }}</li>@endforeach</ul>
                @endif
            </div>
        </form>
    </div>

    <div class="col-xl-5">
        <form method="post" action="{{ route('settings.turnstile') }}" class="card mb-3" autocomplete="off">
            @csrf @method('put')
            <div class="card-body">
                <h2 class="h6 fw-bold">Verificação Cloudflare (Turnstile)
                    <span class="badge {{ \App\Rules\Turnstile::enabled() ? 'badge-soft' : 'badge-off' }} ms-1">{{ \App\Rules\Turnstile::enabled() ? 'Ligada' : 'Desligada' }}</span></h2>
                <p class="text-secondary small">Na Cloudflare, abra <strong>Turnstile → Add widget</strong>, informe o domínio e copie as duas chaves para cá.</p>
                <label class="form-label">Site Key</label><input class="form-control mb-2" name="turnstile_site_key" value="{{ $s::get('turnstile_site_key') }}">
                <label class="form-label">Secret Key</label><input class="form-control mb-3" type="password" name="turnstile_secret" autocomplete="new-password" placeholder="{{ $s::get('turnstile_secret') ? 'salva (deixe em branco para manter)' : '' }}">
                <button class="btn btn-primary">Salvar verificação</button>
            </div>
        </form>

        <div class="card">
            <div class="card-body">
                <h2 class="h6 fw-bold">Categorias</h2>
                <form method="post" action="{{ route('settings.categories') }}" class="d-flex gap-2 mb-3">
                    @csrf
                    <input class="form-control" name="name" placeholder="Nova categoria" maxlength="80" required>
                    <button class="btn btn-outline-primary">Adicionar</button>
                </form>
                @foreach ($categories as $category)
                    <form method="post" action="{{ route('settings.categories.toggle', $category) }}" class="d-flex justify-content-between align-items-center border-top py-1">
                        @csrf
                        <span @class(['text-secondary text-decoration-line-through' => ! $category->is_active])>{{ $category->name }}</span>
                        <button class="btn btn-sm btn-outline-secondary">{{ $category->is_active ? 'Desativar' : 'Ativar' }}</button>
                    </form>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
