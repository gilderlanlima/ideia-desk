<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; }
    h1 { color: #166534; font-size: 16px; margin: 0; } h2 { font-size: 12px; margin: 14px 0 4px; }
    table { width: 100%; border-collapse: collapse; } th, td { border-bottom: 1px solid #e2e8f0; padding: 3px 4px; text-align: left; vertical-align: top; }
    th { background: #dcfce7; }
</style>
</head>
<body>
@php($d = fn ($m) => \App\Services\Reports::duration($m))
<h1>Ideia Desk · Relatório de chamados</h1>
<div>{{ $period }}@if ($company) · {{ $company }}@endif</div>
<h2>Resumo</h2>
<table><tr><th>Chamados</th><th>Resolvidos</th><th>Em aberto</th><th>Atrasados</th><th>1ª resposta</th><th>Resolução</th><th>No prazo</th><th>Tempo</th></tr>
<tr><td>{{ $report['total'] }}</td><td>{{ $report['done'] }}</td><td>{{ $report['open'] }}</td><td>{{ $report['late'] }}</td><td>{{ $d($report['response']) }}</td><td>{{ $d($report['resolve']) }}</td><td>{{ $report['onTime'] === null ? '-' : $report['onTime'].'%' }}</td><td>{{ $d($report['minutes']) }}</td></tr></table>
@foreach ($report['groups'] as $title => $rows)
    <h2>{{ $title }}</h2>
    <table><tr><th>Nome</th><th>Chamados</th><th>Resolvidos</th><th>Tempo</th></tr>
    @foreach ($rows as $row)<tr><td>{{ $row['name'] }}</td><td>{{ $row['total'] }}</td><td>{{ $row['done'] }}</td><td>{{ $d($row['minutes']) }}</td></tr>@endforeach</table>
@endforeach
<h2>Chamados</h2>
<table><tr><th>Número</th><th>Data</th><th>Loja</th><th>Título</th><th>Status</th></tr>
@foreach ($tickets->take(400) as $t)<tr><td>{{ $t->number }}</td><td>{{ $t->created_at->timezone(config('ideiadesk.timezone'))->format('d/m/y') }}</td><td>{{ $t->company->trade_name }}</td><td>{{ $t->title }}</td><td>{{ $t->status->label() }}</td></tr>@endforeach</table>
@if ($tickets->count() > 400)<p>Lista cortada em 400 chamados. A planilha Excel traz todos.</p>@endif
</body>
</html>
