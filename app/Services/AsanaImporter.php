<?php

namespace App\Services;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Company;
use App\Models\Project;
use App\Models\Ticket;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Traz as tarefas exportadas do Asana (CSV) como chamados. Rodar de novo não duplica. */
class AsanaImporter
{
    private const REQUIRED = ['Task ID', 'Created At', 'Completed At', 'Name', 'Projects'];

    public function __construct(private TicketService $tickets) {}

    /** @return array<int, array<string, string>> */
    public function read(string $path): array
    {
        $handle = fopen($path, 'r');
        $header = fgetcsv($handle, escape: '');
        if ($header) {
            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
        }
        if (! $header || array_diff(self::REQUIRED, $header)) {
            throw new RuntimeException('Este arquivo não é uma exportação CSV do Asana.');
        }

        $rows = [];
        while (($line = fgetcsv($handle, escape: '')) !== false) {
            if (count($line) !== count($header)) {
                continue;
            }
            $row = array_combine($header, $line);
            if (preg_match('/^\d+$/', $row['Task ID']) && trim($row['Name']) !== '') {
                $rows[] = $row;
            }
        }
        fclose($handle);

        return $rows;
    }

    /** Primeiro projeto da tarefa: é ele que decide a empresa. */
    public function project(array $row): string
    {
        return trim(explode(',', $row['Projects'])[0]) ?: 'Sem projeto';
    }

    /** "Loja 06 - Troca de máquina" vai direto para a LOJA 06. */
    public function store(array $row): ?Company
    {
        if (! preg_match('/\bloja\s*0*(\d{1,2})\b/iu', $row['Name'], $m)) {
            return null;
        }

        return Company::where('unit_label', sprintf('LOJA %02d', $m[1]))->first();
    }

    /**
     * @param  array<int, array<string, string>>  $rows
     * @param  array<string, int|string>  $map  projeto => id da empresa, ou nome de uma empresa nova
     * @param  array<int, string>  $keepOpen  Task IDs que continuam abertos
     * @return array{imported: int, open: int, skipped: int}
     */
    public function import(array $rows, array $map, array $keepOpen, User $user): array
    {
        $keep = array_flip($keepOpen);
        $result = ['imported' => 0, 'open' => 0, 'skipped' => 0];
        // Do mais antigo para o mais novo, para a numeração seguir a história
        usort($rows, fn ($a, $b) => [$a['Created At'], $a['Task ID']] <=> [$b['Created At'], $b['Task ID']]);

        DB::transaction(function () use ($rows, $map, $keep, $user, &$result) {
            $companies = [];
            foreach ($rows as $row) {
                if (Ticket::where('external_id', $row['Task ID'])->exists()) {
                    $result['skipped']++;

                    continue;
                }

                $project = $this->project($row);
                $company = $this->store($row) ?? ($companies[$project] ??= $this->company($map[$project] ?? $project));
                $this->create($row, $company, $user, isset($keep[$row['Task ID']]));
                $result['imported']++;
                $result['open'] += isset($keep[$row['Task ID']]) ? 1 : 0;
            }
        });

        return $result;
    }

    private function company(int|string $target): Company
    {
        if (is_numeric($target)) {
            return Company::findOrFail($target);
        }

        return Company::firstOrCreate(['trade_name' => $target], ['legal_name' => $target]);
    }

    private function create(array $row, Company $company, User $user, bool $open): void
    {
        $tz = config('ideiadesk.timezone');
        $date = fn (?string $d) => $d ? CarbonImmutable::parse($d, $tz)->setTime(9, 0)->utc() : null;
        $created = $date($row['Created At']) ?? now();
        $completed = $date($row['Completed At'] ?? null);

        $assignee = trim($row['Assignee'] ?? '');
        $isMe = $assignee !== '' && str_starts_with(mb_strtolower($user->name), mb_strtolower($assignee));
        $lines = [trim($row['Notes'] ?? '') ?: '(sem descrição no Asana)', '', '---', "Importado do Asana · projeto {$row['Projects']}"];
        if ($assignee !== '' && ! $isMe) {
            $lines[] = "Responsável no Asana: {$assignee}";
        }

        $ticket = new Ticket;
        $ticket->timestamps = false;
        $ticket->forceFill([
            'company_id' => $company->id,
            'number' => $this->tickets->nextNumber($created->setTimezone($tz)->year),
            'requester_id' => $user->id,
            'assignee_id' => $isMe ? $user->id : null,
            'title' => mb_substr(trim($row['Name']), 0, 180),
            'description' => implode("\n", $lines),
            'status' => $open ? TicketStatus::Aberto : TicketStatus::Concluido,
            'priority' => match ($row['Priority'] ?? '') {
                'High' => TicketPriority::Alta, 'Low' => TicketPriority::Baixa, default => TicketPriority::Normal,
            },
            'origin' => 'asana',
            'project_id' => Project::firstOrCreate(['company_id' => null, 'name' => mb_substr($this->project($row), 0, 120)], ['description' => 'Importado do Asana'])->id,
            'external_id' => $row['Task ID'],
            'due_date' => ($row['Due Date'] ?? '') ?: null,
            'created_at' => $created,
            'updated_at' => $date($row['Last Modified'] ?? null) ?? $created,
            // Sem data de conclusão no Asana, vale a última alteração
            'resolved_at' => $open ? null : ($completed ?? $date($row['Last Modified'] ?? null) ?? $created),
            'closed_at' => $open ? null : ($completed ?? $date($row['Last Modified'] ?? null) ?? $created),
        ])->save();
    }
}
