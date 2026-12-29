<?php

namespace App\Services;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/** Prazos contados só dentro do horário de atendimento. */
class Sla
{
    /** @return array{start: string, end: string, days: array<int, int>} */
    public function hours(): array
    {
        return [
            'start' => Settings::get('work_start', '08:00'),
            'end' => Settings::get('work_end', '18:00'),
            // 1 = segunda ... 7 = domingo
            'days' => array_map('intval', explode(',', Settings::get('work_days', '1,2,3,4,5'))),
        ];
    }

    public function add(CarbonInterface $from, int $minutes): CarbonImmutable
    {
        ['start' => $start, 'end' => $end, 'days' => $days] = $this->hours();
        $at = CarbonImmutable::instance($from)->setTimezone(config('ideiadesk.timezone'));

        // Limite de voltas para uma configuração errada não travar o sistema
        for ($i = 0; $i < 1000; $i++) {
            $open = $at->setTimeFromTimeString($start);
            $close = $at->setTimeFromTimeString($end);

            if (in_array($at->dayOfWeekIso, $days, true) && $at < $close) {
                $at = $at->max($open);
                $available = (int) $at->diffInMinutes($close);
                if ($minutes <= $available) {
                    return $at->addMinutes($minutes)->utc();
                }
                $minutes -= $available;
            }

            $at = $at->addDay()->setTimeFromTimeString($start);
        }

        return $at->utc();
    }

    /** Minutos úteis entre dois momentos. */
    public function between(CarbonInterface $from, CarbonInterface $to): int
    {
        ['start' => $start, 'end' => $end, 'days' => $days] = $this->hours();
        $tz = config('ideiadesk.timezone');
        $from = CarbonImmutable::instance($from)->setTimezone($tz);
        $to = CarbonImmutable::instance($to)->setTimezone($tz);
        $total = 0;

        for ($day = $from->startOfDay(), $i = 0; $day <= $to && $i < 1000; $day = $day->addDay(), $i++) {
            if (! in_array($day->dayOfWeekIso, $days, true)) {
                continue;
            }
            $a = $from->max($day->setTimeFromTimeString($start));
            $b = $to->min($day->setTimeFromTimeString($end));
            $total += $a < $b ? (int) $a->diffInMinutes($b) : 0;
        }

        return $total;
    }

    public function apply(Ticket $ticket): void
    {
        $policy = DB::table('sla_policies')->where('priority', $ticket->priority->value)->first();
        if (! $policy) {
            return;
        }

        $from = $ticket->created_at ?? now();
        $ticket->response_due_at = $this->add($from, $policy->response_minutes);
        $ticket->resolve_due_at = $this->add($from, $policy->resolve_minutes);
    }

    /** Enquanto espera o solicitante ou um terceiro, o relógio para. */
    public function onStatusChange(Ticket $ticket, TicketStatus $new): void
    {
        $waiting = in_array($new, [TicketStatus::AguardandoSolicitante, TicketStatus::AguardandoTerceiro], true);

        if ($waiting) {
            $ticket->paused_at ??= now();
        } elseif ($ticket->paused_at) {
            if ($ticket->resolve_due_at) {
                $ticket->resolve_due_at = $this->add($ticket->resolve_due_at, $this->between($ticket->paused_at, now()));
            }
            $ticket->paused_at = null;
        }
    }
}
