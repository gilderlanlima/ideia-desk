@extends('layouts.app')
@section('title', 'Tarefa')

@section('content')
<a class="small text-decoration-none" href="{{ route('projects.show', $task->project) }}"><i class="bi bi-arrow-left"></i> {{ $task->project->name }}</a>
<h1 class="h4 fw-bold my-2">Tarefa</h1>
<form method="post" action="{{ route('tasks.update', $task) }}" class="card" style="max-width: 640px">
    @csrf @method('put')
    <div class="card-body d-flex flex-column gap-2">@include('tasks.fields')<button class="btn btn-primary">Salvar</button></div>
</form>
@endsection
