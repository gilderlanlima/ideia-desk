<?php

namespace App\Services;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class Reports
{
    public function __construct(private Sla $sla) {}

    /** Chamados abertos no período, só das empresas permitidas. */
    public function tickets(User $user, array $companyIds, CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return Ticket::visibleTo($user)->whereIn('company_id', $companyIds)
            ->whereBetween('created_at', [$from->startOfDay()->utc(), $to->endOfDay()->utc()])
            ->with(['company', 'requester', 'assignee', 'category', 'equipment'])
            ->withSum('timeEntries', 'minutes')
            ->orderBy('created_at')->get();
    }

    public function build(Collection $tickets): array
    {
        $done = $tickets->filter(fn (Ticket $t) => $t->resolved_at || $t->status === TicketStatus::Concluido);
        // Histórico do Asana não tem hora exata: fica fora dos tempos médios e do prazo
        $measured = $tickets->where('origin', '!=', 'asana');
        $response = $measured->whereNotNull('first_response_at')->map(fn ($t) => $this->sla->between($t->created_at, $t->first_response_at));
        $resolve = $measured->whereNotNull('resolved_at')->map(fn ($t) => $this->sla->between($t->created_at, $t->resolved_at));
        $due = $measured->whereNotNull('resolve_due_at')->whereNotNull('resolved_at');

        $group = fn (callable $key) => $tickets->groupBy($key)->map(fn (Collection $g, $name) => [
            'name' => $name,
            'total' => $g->count(),
            'done' => $g->filter(fn ($t) => $t->status->isFinished() || $t->status === TicketStatus::Resolvido)->count(),
            'minutes' => (int) $g->sum('time_entries_sum_minutes'),
        ])->sortByDesc('total')->values();

        return [
            'total' => $tickets->count(),
            'done' => $done->count(),
            'open' => $tickets->reject(fn ($t) => $t->status->isFinished())->count(),
            'late' => $tickets->filter(fn ($t) => $t->slaState() === 'atrasado')->count(),
            'response' => $response->isEmpty() ? null : (int) round($response->avg()),
            'resolve' => $resolve->isEmpty() ? null : (int) round($resolve->avg()),
            'onTime' => $due->isEmpty() ? null : (int) round($due->filter(fn ($t) => $t->resolved_at <= $t->resolve_due_at)->count() * 100 / $due->count()),
            'minutes' => (int) $tickets->sum('time_entries_sum_minutes'),
            'groups' => [
                'Por loja' => $group(fn ($t) => $t->company->trade_name),
                'Por categoria' => $group(fn ($t) => $t->category?->name ?? 'Sem categoria'),
                'Por responsável' => $group(fn ($t) => $t->assignee?->name ?? 'Sem responsável'),
                'Por status' => $group(fn ($t) => $t->status->label()),
                'Por prioridade' => $group(fn ($t) => $t->priority->label()),
            ],
            // Mesmo equipamento ou mesma loja e categoria voltando
            'recurring' => $tickets->filter(fn ($t) => $t->category_id)
                ->groupBy(fn ($t) => $t->company->trade_name.' · '.($t->equipment?->name ?? $t->category->name))
                ->map->count()->filter(fn ($n) => $n >= 3)->sortDesc()->take(10),
        ];
    }

    public static function duration(?int $minutes): string
    {
        return $minutes === null ? '-' : sprintf('%dh%02d', intdiv($minutes, 60), $minutes % 60);
    }
}
