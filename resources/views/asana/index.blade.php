@extends('layouts.app')
@section('title', 'Importar do Asana')

@section('content')
<h1 class="h4 fw-bold mb-3">Importar do Asana</h1>
<form method="post" action="{{ route('asana.upload') }}" enctype="multipart/form-data" class="card mb-3" style="max-width: 720px">
    @csrf
    <div class="card-body">
        <p class="text-secondary">No Asana, abra o projeto, clique na setinha ao lado do nome e escolha <strong>Exportar → CSV</strong>. Envie um ou vários arquivos.</p>
        <input class="form-control mb-2 @error('files') is-invalid @enderror" type="file" name="files[]" accept=".csv" multiple required>
        @error('files')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        <button class="btn btn-outline-primary">Ler arquivos</button>
    </div>
</form>

@if ($rows)
    <form method="post" action="{{ route('asana.import') }}" class="card">
        @csrf
        <div class="card-body">
            <p><strong>{{ $new->count() }}</strong> tarefas novas · {{ $already }} já importadas. Tarefa com "Loja NN" no nome vai para a loja; as demais, para a empresa escolhida abaixo.</p>
            @foreach ($projects as $name => $info)
                <div class="row g-2 align-items-center mb-2">
                    <div class="col-md-5"><strong>{{ $name }}</strong> <span class="small text-secondary">{{ $info['total'] }} tarefas, {{ $info['stores'] }} de loja</span></div>
                    <div class="col-md-7"><select class="form-select" name="map[{{ md5($name) }}]" aria-label="Empresa para {{ $name }}">
                        <option value="nova">Criar empresa "{{ $name }}"</option>
                        @foreach ($companies as $company)<option value="{{ $company->id }}">{{ $company->trade_name }}</option>@endforeach
                    </select></div>
                </div>
            @endforeach
            @if ($pending->isNotEmpty())
                <h2 class="h6 fw-bold mt-3">Não concluídas no Asana: marque as que continuam abertas</h2>
                <div style="max-height: 320px; overflow-y: auto">
                    @foreach ($pending as $task)
                        <label class="form-check"><input class="form-check-input" type="checkbox" name="open[]" value="{{ $task['Task ID'] }}" checked> {{ $task['Name'] }} <span class="small text-secondary">{{ $task['Projects'] }}</span></label>
                    @endforeach
                </div>
            @endif
            <button class="btn btn-primary mt-3" @disabled($new->isEmpty())>Importar</button>
        </div>
    </form>
@endif
@endsection
