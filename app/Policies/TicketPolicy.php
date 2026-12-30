<?php

namespace App\Policies;

use App\Models\Company;
use App\Models\Ticket;
use App\Models\User;
use App\Support\Access;

class TicketPolicy
{
    private static function role(User $user, int $companyId): ?string
    {
        return $user->membershipFor($companyId)?->role->key;
    }

    /** Gestor acompanha, mas não abre chamado. */
    public function createIn(User $user, Company $company): bool
    {
        return $company->is_active && ($user->is_master || in_array(self::role($user, $company->id), ['support', 'requester'], true));
    }

    public function view(User $user, Ticket $ticket): bool
    {
        return Ticket::visibleTo($user)->whereKey($ticket->id)->exists();
    }

    /** Assumir, mudar status, prioridade, prazo e escrever nota interna. */
    public function attend(User $user, Ticket $ticket): bool
    {
        if ($user->is_master) {
            return true;
        }

        return self::role($user, $ticket->company_id) === 'support' && in_array(Access::ticketLevel($user, $ticket), [null, 'participate'], true);
    }

    /** Notas internas: suporte e gestor. */
    public function seeInternal(User $user, Ticket $ticket): bool
    {
        return $user->is_master || in_array(self::role($user, $ticket->company_id), ['support', 'manager'], true);
    }

    public function comment(User $user, Ticket $ticket): bool
    {
        if ($ticket->status->isFinished() || ! $this->view($user, $ticket)) {
            return false;
        }

        $level = Access::ticketLevel($user, $ticket);

        return $level === null ? self::role($user, $ticket->company_id) !== 'manager' : $level === 'participate';
    }

    /** O solicitante confirma a solução ou diz que não resolveu. */
    public function confirm(User $user, Ticket $ticket): bool
    {
        return $ticket->status === \App\Enums\TicketStatus::Resolvido && $this->comment($user, $ticket);
    }
}
