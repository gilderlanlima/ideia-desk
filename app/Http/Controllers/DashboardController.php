<?php

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Models\Company;
use App\Models\Equipment;
use App\Services\Charts;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $current = app(\App\Support\CurrentCompany::class);
        $ids = $current->ids();

        $open = Ticket::visibleTo($user)->whereIn('company_id', $ids)
            ->whereNotIn('status', [TicketStatus::Concluido, TicketStatus::Cancelado]);

        return view('dashboard', [
            // Gráficos para quem gerencia; a loja fica com a tela simples
            'charts' => $user->can('viewAny', Equipment::class) ? app(Charts::class)->build($user, $ids) : null,
            'openCount' => (clone $open)->count(),
            'urgentCount' => (clone $open)->whereIn('priority', ['urgente', 'critica'])->count(),
            'waitingCount' => (clone $open)->where('status', TicketStatus::AguardandoSolicitante)->count(),
            'tickets' => (clone $open)->with(['company', 'requester'])->latest('updated_at')->limit(8)->get(),
            'canOpen' => $current->available()->contains(fn (Company $c) => $user->can('createIn', [Ticket::class, $c])),
            'companies' => Company::visibleTo($user)->whereIn('id', $ids)->orderBy('trade_name')->get(),
            'usersCount' => $user->hasPermission('users.view')
                ? User::visibleTo($user)->where('is_active', true)
                    ->when($current->get(), fn (Builder $q, $company) => $q->whereHas('memberships', fn ($m) => $m->where('company_id', $company->id)))
                    ->count()
                : null,
        ]);
    }
}
