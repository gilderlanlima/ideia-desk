<h2 class="h6 fw-bold mt-4">Gráficos</h2>
<div class="row g-3">
    <div class="col-lg-8">
        <div class="card h-100"><div class="card-body">
            <h3 class="h6 fw-bold">Chamados por mês</h3>
            <div class="legend"><span><i class="s1"></i>Abertos</span><span><i class="s2"></i>Encerrados</span></div>
            @php $max = max(1, $charts['months']->max('opened'), $charts['months']->max('closed')); @endphp
            <div class="columns" role="img" aria-label="Chamados abertos e encerrados nos últimos seis meses">
                @foreach ($charts['months'] as $month)
                    <div class="month">
                        <div class="pair">
                            @foreach (['opened' => 's1', 'closed' => 's2'] as $key => $class)
                                <div class="column" title="{{ $month['label'] }}: {{ $month[$key] }}">
                                    <span>{{ $month[$key] ?: '' }}</span>
                                    <div class="{{ $class }}" style="height: {{ round($month[$key] / $max * 120) }}px"></div>
                                </div>
                            @endforeach
                        </div>
                        <small>{{ $month['label'] }}</small>
                    </div>
                @endforeach
            </div>
            <table class="visually-hidden"><tr><th>Mês</th><th>Abertos</th><th>Encerrados</th></tr>
                @foreach ($charts['months'] as $month)<tr><td>{{ $month['label'] }}</td><td>{{ $month['opened'] }}</td><td>{{ $month['closed'] }}</td></tr>@endforeach
            </table>
        </div></div>
    </div>
    <div class="col-lg-4">@include('partials.bars', ['title' => 'Chamados por status', 'items' => $charts['status'], 'empty' => 'Nenhum chamado ainda.'])</div>
    <div class="col-lg-6">@include('partials.bars', ['title' => 'Chamados em aberto por loja', 'items' => $charts['byStore'], 'empty' => 'Nenhum chamado em aberto.'])</div>
    <div class="col-lg-6">@include('partials.bars', ['title' => 'Equipamentos por tipo', 'items' => $charts['equipmentByType'], 'empty' => 'Nenhum equipamento cadastrado.'])</div>
</div>
