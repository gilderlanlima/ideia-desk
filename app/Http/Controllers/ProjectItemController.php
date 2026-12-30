<?php

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Models\Company;
use App\Models\Project;
use App\Models\Ticket;
use App\Services\TicketService;
use App\Support\Staff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Os itens da lista do projeto (como no Asana): incluir, registrar atividade, concluir e reordenar. */
class ProjectItemController extends Controller
{
    public function __construct(private TicketService $tickets) {}

    public function store(Request $request, Project $project): RedirectResponse
    {
        $this->ensureProject($request, $project);
        $companies = Company::visibleTo($request->user())->where('is_active', true)->pluck('id')->all();
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'company_id' => [$project->company_id ? 'nullable' : 'required', Rule::in($companies)],
        ]);
        $company = Company::findOrFail($project->company_id ?? $data['company_id']);
        $item = $this->tickets->addToProject($project, $company, $request->user(), $data['title']);

        return $this->back($project, $item)->with('status', 'Item incluído.');
    }

    public function register(Request $request, Project $project, Ticket $ticket): RedirectResponse
    {
        $this->ensureItem($request, $project, $ticket);
        $data = $request->validate(['body' => ['nullable', 'required_without:photos', 'string', 'max:10000']] + Ticket::PHOTO_RULES);
        // Registro da equipe: a loja não vê
        $this->tickets->comment($ticket, $request->user(), $data['body'] ?? null, true, $request->file('photos', []));

        return $this->back($project, $ticket);
    }

    public function toggle(Request $request, Project $project, Ticket $ticket): RedirectResponse
    {
        $this->ensureItem($request, $project, $ticket);
        $done = $ticket->status->isFinished() || $ticket->status === TicketStatus::Resolvido;
        DB::transaction(fn () => $this->tickets->moveTo($ticket, $request->user(), $done ? TicketStatus::Aberto : TicketStatus::Concluido));

        return $this->back($project, $request->integer('aberto') === $ticket->id ? $ticket : null)
            ->with('status', $done ? "{$ticket->title} reaberto." : "{$ticket->title} concluído.");
    }

    public function reorder(Request $request, Project $project)
    {
        $this->ensureProject($request, $project);
        $data = $request->validate(['order' => ['required', 'array', 'max:1000'], 'order.*' => ['integer']]);
        $allowed = Ticket::visibleTo($request->user())->where('project_id', $project->id)->whereKey($data['order'])->pluck('id')->flip();

        DB::transaction(function () use ($data, $allowed) {
            foreach (array_values(array_filter($data['order'], fn ($id) => $allowed->has($id))) as $position => $id) {
                // Direto na tabela: mudar a ordem não é atualização do chamado
                DB::table('tickets')->where('id', $id)->update(['project_position' => $position]);
            }
        });

        return response()->json(['ok' => true]);
    }

    private function back(Project $project, ?Ticket $item): RedirectResponse
    {
        return redirect()->route('projects.show', ['project' => $project] + ($item ? ['item' => $item->id] : []));
    }

    private function ensureProject(Request $request, Project $project): void
    {
        abort_unless(Staff::isStaff($request->user()) && Project::visibleTo($request->user())->whereKey($project->id)->exists(), 404);
    }

    private function ensureItem(Request $request, Project $project, Ticket $ticket): void
    {
        $this->ensureProject($request, $project);
        abort_unless($ticket->project_id === $project->id && Ticket::visibleTo($request->user())->whereKey($ticket->id)->exists(), 404);
        Gate::authorize('attend', $ticket);
    }
}
