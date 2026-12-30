<?php

namespace App\Services;

use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;
use Throwable;

/** Quem é avisado de cada acontecimento. Quem fez a ação nunca é avisado dela. */
class Notifier
{
    public function opened(Ticket $ticket, User $by): void
    {
        $urgent = in_array($ticket->priority->value, ['urgente', 'critica'], true) ? 'URGENTE · ' : '';
        $this->send($ticket->attendants(), $by, $ticket, "{$urgent}{$ticket->company->trade_name} abriu um chamado.");
    }

    public function commented(Ticket $ticket, User $by, bool $internal): void
    {
        $team = $ticket->assignee ? collect([$ticket->assignee]) : $ticket->attendants();

        if ($internal) {
            $this->send($team, $by, $ticket, "{$by->name} escreveu uma nota interna.");
        } elseif ($by->id === $ticket->requester_id) {
            $this->send($team, $by, $ticket, "{$by->name} respondeu.");
        } else {
            $this->send(collect([$ticket->requester]), $by, $ticket, "{$by->name} respondeu o seu chamado.");
        }
    }

    public function statusChanged(Ticket $ticket, User $by): void
    {
        if ($by->id !== $ticket->requester_id) {
            $this->send(collect([$ticket->requester]), $by, $ticket, 'O chamado agora está: '.$ticket->status->label().'.');
        }
    }

    public function assigned(Ticket $ticket, User $by): void
    {
        if ($ticket->assignee_id) {
            $this->send(collect([$ticket->assignee()->first()]), $by, $ticket, "{$by->name} passou um chamado para você.");
        }
    }

    private function send(Collection $users, User $by, Ticket $ticket, string $message): void
    {
        // Histórico importado não dispara aviso
        if ($ticket->origin === 'asana') {
            return;
        }

        try {
            Notification::send(
                $users->filter(fn (?User $u) => $u && $u->is_active && $u->id !== $by->id && $u->can('view', $ticket)),
                new TicketNotification($ticket, $message),
            );
        } catch (Throwable $e) {
            report($e); // falha no aviso não pode perder o chamado
        }
    }
}
