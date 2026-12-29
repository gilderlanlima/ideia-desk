<?php

namespace App\Services;

use App\Models\Equipment;
use App\Models\Ticket;
use App\Models\User;
use App\Enums\TicketStatus;
use Illuminate\Support\Carbon;

/** Números dos gráficos, sempre dentro do que o usuário pode ver. */
class Charts
{
    public function build(User $user, array $companyIds): array
    {
        $tz = config('ideiadesk.timezone');
        $tickets = fn () => Ticket::visibleTo($user)->whereIn('company_id', $companyIds);

        $start = Carbon::now($tz)->startOfMonth()->subMonths(5);
        $rows = $tickets()->where(fn ($q) => $q->where('created_at', '>=', $start->copy()->utc())->orWhere('closed_at', '>=', $start->copy()->utc()))
            ->get(['created_at', 'closed_at']);
        $names = [1 => 'jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'];
        $months = collect(range(0, 5))->map(function (int $i) use ($start, $rows, $names, $tz) {
            $month = $start->copy()->addMonths($i);
            $in = fn (string $field) => $rows->filter(fn ($t) => $t->$field?->copy()->timezone($tz)->isSameMonth($month, true))->count();

            return ['label' => $names[$month->month].'/'.$month->format('y'), 'opened' => $in('created_at'), 'closed' => $in('closed_at')];
        });

        $status = $tickets()->toBase()->selectRaw('status, count(*) total')->groupBy('status')->pluck('total', 'status');
        $byStore = $tickets()->whereNotIn('status', [TicketStatus::Concluido, TicketStatus::Cancelado])
            ->selectRaw('company_id, count(*) total')->groupBy('company_id')->with('company')->orderByDesc('total')->get();

        return [
            'months' => $months,
            'status' => collect(TicketStatus::cases())->filter(fn ($s) => isset($status[$s->value]))
                ->map(fn ($s) => ['label' => $s->label(), 'value' => $status[$s->value]])->values(),
            'byStore' => $byStore->map(fn ($row) => ['label' => $row->company->trade_name, 'value' => $row->total]),
            'equipmentByType' => Equipment::visibleTo($user)->whereIn('company_id', $companyIds)->where('status', '!=', 'baixado')
                ->selectRaw('type, count(*) total')->groupBy('type')->orderByDesc('total')->get()
                ->map(fn ($row) => ['label' => $row->typeLabel(), 'value' => $row->total]),
        ];
    }
}
