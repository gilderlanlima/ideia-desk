<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Ticket;
use App\Models\User;
use App\Models\UserGroup;
use App\Support\Access;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Quem pode ver e quem pode participar de um projeto ou chamado. Só o administrador mexe. */
class AccessController extends Controller
{
    public function project(Project $project): View
    {
        return $this->form('project_id', $project->id, $project->name, route('access.project.update', $project), route('projects.show', $project));
    }

    public function ticket(Ticket $ticket): View
    {
        return $this->form('ticket_id', $ticket->id, "{$ticket->number} · {$ticket->title}", route('access.ticket.update', $ticket), route('tickets.show', $ticket));
    }

    public function updateProject(Request $request, Project $project): RedirectResponse
    {
        $this->save($request, 'project_id', $project->id);
        Audit::log('access.project', $project);

        return redirect()->route('projects.show', $project)->with('status', 'Acesso atualizado.');
    }

    public function updateTicket(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->save($request, 'ticket_id', $ticket->id);
        Audit::log('access.ticket', $ticket, $ticket->company_id);

        return redirect()->route('tickets.show', $ticket)->with('status', 'Acesso atualizado.');
    }

    private function form(string $column, int $id, string $title, string $action, string $back): View
    {
        Gate::authorize('manage-platform');
        $grants = DB::table('access_grants')->where($column, $id)->get();

        return view('access.edit', [
            'title' => $title,
            'action' => $action,
            'back' => $back,
            'groups' => UserGroup::withCount('users')->orderBy('name')->get(),
            // O administrador já vê tudo, não precisa ser marcado
            'users' => User::where('is_active', true)->where('is_master', false)->orderBy('name')->get(),
            'groupLevels' => $grants->whereNotNull('user_group_id')->pluck('level', 'user_group_id'),
            'userLevels' => $grants->whereNotNull('user_id')->pluck('level', 'user_id'),
        ]);
    }

    private function save(Request $request, string $column, int $id): void
    {
        Gate::authorize('manage-platform');
        $level = ['nullable', Rule::in(array_keys(Access::LEVELS))];
        $data = $request->validate(['groups' => ['array'], 'groups.*' => $level, 'users' => ['array'], 'users.*' => $level]);

        $rows = [];
        foreach (['user_group_id' => [$data['groups'] ?? [], UserGroup::query()], 'user_id' => [$data['users'] ?? [], User::where('is_master', false)]] as $key => [$chosen, $query]) {
            $chosen = array_filter($chosen);
            foreach ($query->whereKey(array_keys($chosen))->pluck('id') as $who) {
                $rows[] = [$column => $id, $key => $who, 'level' => $chosen[$who], 'created_at' => now(), 'updated_at' => now()];
            }
        }

        DB::transaction(function () use ($column, $id, $rows) {
            DB::table('access_grants')->where($column, $id)->delete();
            foreach ($rows as $row) {
                DB::table('access_grants')->insert($row);
            }
        });
    }
}
