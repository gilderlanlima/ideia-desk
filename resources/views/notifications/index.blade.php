@extends('layouts.app')
@section('title', 'Avisos')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 fw-bold mb-0">Avisos</h1>
    <form method="post" action="{{ route('notifications.read') }}">@csrf<button class="btn btn-sm btn-outline-secondary">Marcar tudo como lido</button></form>
</div>
<div class="card"><div class="list-group list-group-flush">
    @forelse ($notifications as $n)
        <a class="list-group-item list-group-item-action bg-transparent" href="{{ route('notifications.open', $n->id) }}">
            <div class="d-flex justify-content-between gap-2">
                <span @class(['fw-bold' => ! $n->read_at])>{{ $n->data['number'] }} · {{ $n->data['title'] }}</span>
                <small class="text-secondary text-nowrap">{{ $n->created_at->setTimezone(config('ideiadesk.timezone'))->format('d/m H:i') }}</small>
            </div>
            <div class="small text-secondary">{{ $n->data['message'] }}</div>
        </a>
    @empty
        <div class="list-group-item bg-transparent text-secondary">Nenhum aviso por aqui.</div>
    @endforelse
</div></div>
<div class="mt-3">{{ $notifications->links() }}</div>
@endsection
