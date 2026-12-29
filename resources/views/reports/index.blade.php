@extends('layouts.app')
@section('title', 'Relatórios')

@section('content')
@php($d = fn ($m) => \App\Services\Reports::duration($m))
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
    <h1 class="h4 fw-bold mb-0">Relatórios</h1>
    <form method="get" class="d-flex flex-wrap gap-2 align-items-end">
        <div><label class="form-label" for="de">De</label><input class="form-control" type="date" id="de" name="de" value="{{ $from->toDateString() }}"></div>
        <div><label class="form-label" for="ate">Até</label><input class="form-control" type="date" id="ate" name="ate" value="{{ $to->toDateString() }}"></div>
        <button class="btn btn-primary">Filtrar</button>
        <a class="btn btn-outline-secondary" href="{{ route('reports.export', ['format' => 'csv', 'de' => $from->toDateString(), 'ate' => $to->toDateString()]) }}"><i class="bi bi-file-earmark-spreadsheet"></i> Excel</a>
        <a class="btn btn-outline-secondary" href="{{ route('reports.export', ['format' => 'pdf', 'de' => $from->toDateString(), 'ate' => $to->toDateString()]) }}"><i class="bi bi-file-earmark-pdf"></i> PDF</a>
    </form>
</div>

<div class="row g-3 mb-3">
    @foreach ([['Chamados', $report['total']], ['Resolvidos', $report['done']], ['Em aberto', $report['open']], ['Atrasados', $report['late']],
        ['1ª resposta (média)', $d($report['response'])], ['Resolução (média)', $d($report['resolve'])], ['Dentro do prazo', $report['onTime'] === null ? '-' : $report['onTime'].'%'], ['Tempo registrado', $d($report['minutes'])]] as [$label, $value])
        <div class="col-6 col-md-3"><div class="card h-100"><div class="card-body"><div class="small text-secondary">{{ $label }}</div><div class="h3 fw-bold mb-0">{{ $value }}</div></div></div></div>
    @endforeach
</div>
<p class="small text-secondary">Os tempos contam só o horário de atendimento. O histórico importado do Asana entra nas quantidades, mas não nos tempos.</p>

<div class="row g-3">
    @foreach ($report['groups'] as $title => $rows)
        <div class="col-lg-6"><div class="card h-100"><div class="card-body">
            <h2 class="h6 fw-bold">{{ $title }}</h2>
            <div class="table-responsive"><table class="table table-sm mb-0">
                <thead><tr><th></th><th class="text-end">Chamados</th><th class="text-end">Resolvidos</th><th class="text-end">Tempo</th></tr></thead>
                <tbody>@forelse ($rows as $row)<tr><td>{{ $row['name'] }}</td><td class="text-end">{{ $row['total'] }}</td><td class="text-end">{{ $row['done'] }}</td><td class="text-end">{{ $d($row['minutes']) }}</td></tr>
                @empty<tr><td colspan="4" class="text-secondary">Sem chamados no período.</td></tr>@endforelse</tbody>
            </table></div>
        </div></div></div>
    @endforeach
    @if ($report['recurring']->isNotEmpty())
        <div class="col-lg-6"><div class="card h-100"><div class="card-body">
            <h2 class="h6 fw-bold">Problemas que se repetem (3 ou mais)</h2>
            @foreach ($report['recurring'] as $name => $n)<div class="d-flex justify-content-between border-top py-1"><span>{{ $name }}</span><strong>{{ $n }}</strong></div>@endforeach
        </div></div></div>
    @endif
</div>
@endsection
