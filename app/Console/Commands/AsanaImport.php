<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Models\User;
use App\Services\AsanaImporter;
use Illuminate\Console\Command;

class AsanaImport extends Command
{
    protected $signature = 'asana:import {dir : Pasta com os CSVs}
        {--company= : Empresa para o que não for de uma loja}
        {--separate=* : Projetos que viram uma empresa própria}
        {--keep-open : Mantém abertas as tarefas não concluídas no Asana}';

    protected $description = 'Importa os CSVs do Asana como chamados';

    public function handle(AsanaImporter $importer): int
    {
        $user = User::where('is_master', true)->orderBy('id')->firstOrFail();
        $rows = [];
        foreach (glob(rtrim($this->argument('dir'), '/\\').'/*.csv') as $file) {
            $rows = array_merge($rows, $importer->read($file));
        }
        if (! $rows) {
            $this->error('Nenhuma tarefa encontrada.');

            return self::FAILURE;
        }

        $map = [];
        foreach ($rows as $row) {
            $project = $importer->project($row);
            $map[$project] = in_array($project, $this->option('separate'), true) ? $project : ($this->option('company') ?: $project);
        }
        $keep = $this->option('keep-open') ? collect($rows)->where('Completed At', '')->pluck('Task ID')->all() : [];
        $result = $importer->import($rows, $map, $keep, $user);

        $this->info("Importados: {$result['imported']} (abertos: {$result['open']}). Já existiam: {$result['skipped']}.");
        $this->table(['Empresa', 'Chamados'], Company::query()->join('tickets', 'tickets.company_id', '=', 'companies.id')
            ->where('tickets.origin', 'asana')->groupBy('trade_name')->orderBy('trade_name')->selectRaw('trade_name, count(*) c')->get()->map(fn ($r) => [$r->trade_name, $r->c]));

        return self::SUCCESS;
    }
}
