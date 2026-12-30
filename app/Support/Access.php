<?php

namespace App\Support;

use App\Models\Project;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Acesso marcado em projeto ou chamado. Com alguém marcado, só os marcados (e o administrador) entram;
 * sem ninguém, vale a regra de sempre. A marcação do chamado vence a do projeto.
 */
class Access
{
    public const LEVELS = ['view' => 'Só ver', 'participate' => 'Ver e participar'];

    /** As liberações que valem para a pessoa, diretas ou por grupo. */
    private static function mine(User $user): Builder
    {
        return DB::table('access_grants')->where(fn (Builder $q) => $q->where('user_id', $user->id)
            ->orWhereIn('user_group_id', DB::table('user_group_user')->where('user_id', $user->id)->select('user_group_id')));
    }

    public static function myProjects(User $user): Builder
    {
        return self::mine($user)->whereNotNull('project_id')->select('project_id');
    }

    public static function myTickets(User $user): Builder
    {
        return self::mine($user)->whereNotNull('ticket_id')->select('ticket_id');
    }

    public static function restrictedProjects(): Builder
    {
        return DB::table('access_grants')->whereNotNull('project_id')->select('project_id');
    }

    public static function restrictedTickets(): Builder
    {
        return DB::table('access_grants')->whereNotNull('ticket_id')->select('ticket_id');
    }

    /** Null quando nada foi marcado (vale a regra de sempre); senão o nível da pessoa, ou "none". */
    public static function ticketLevel(User $user, Ticket $ticket): ?string
    {
        if ($user->is_master) {
            return null;
        }
        if (DB::table('access_grants')->where('ticket_id', $ticket->id)->exists()) {
            return self::best(self::mine($user)->where('ticket_id', $ticket->id)->pluck('level')->all());
        }

        return $ticket->project_id ? self::projectLevel($user, $ticket->project_id) : null;
    }

    public static function projectLevel(User $user, Project|int $project): ?string
    {
        $id = $project instanceof Project ? $project->id : $project;
        if ($user->is_master || ! DB::table('access_grants')->where('project_id', $id)->exists()) {
            return null;
        }

        return self::best(self::mine($user)->where('project_id', $id)->pluck('level')->all());
    }

    private static function best(array $levels): string
    {
        return in_array('participate', $levels, true) ? 'participate' : ($levels ? 'view' : 'none');
    }
}
