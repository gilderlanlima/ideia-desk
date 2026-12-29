@extends('layouts.app')
@section('title', 'Atividade')

@section('content')
<a class="small text-decoration-none" href="{{ route('activities.index') }}"><i class="bi bi-arrow-left"></i> Atividades</a>
<h1 class="h4 fw-bold my-2">Editar atividade</h1>
<form method="post" action="{{ route('activities.update', $activity) }}" class="card mb-2">
    @csrf @method('put')
    <div class="card-body d-flex flex-column gap-2">@include('activities.fields')<div><button class="btn btn-primary">Salvar</button></div></div>
</form>
<form method="post" action="{{ route('activities.destroy', $activity) }}" data-confirm="Apagar esta atividade? Não dá para desfazer.">
    @csrf @method('delete')
    <button class="btn btn-sm btn-outline-danger">Apagar atividade</button>
</form>
@endsection
