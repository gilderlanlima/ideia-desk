<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Ticket;
use App\Services\TicketService;
use App\Support\Access;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** O que a loja enxerga dos projetos liberados: os itens dela e o histórico, só para leitura. */
class StoreProjectController extends Controller
{
    /** Solicitação nova dentro do projeto, por quem foi marcado para participar. */
    public function store(Request $request, Project $project, TicketService $tickets): RedirectResponse
    {
        $user = $request->user();
        abort_unless(! $project->is_archived && Access::projectLevel($user, $project) === 'participate', 404);
        $data = $request->validate(['title' => ['required', 'string', 'max:180']]);
        $company = $user->activeMemberships()->first()?->company ?? $project->company;
        abort_unless((bool) $company, 403);
        $item = $tickets->addToProject($project, $company, $user, $data['title']);

        return redirect()->route('store.projects', ['item' => $item->id])->with('status', 'Solicitação enviada.');
    }

    public function __invoke(Request $request): View
    {
        $items = Project::itemsForStore($request->user())->with(['project', 'company'])->get()
            ->sortBy(['project.name', 'title'], SORT_NATURAL);
        $selected = $request->integer('item') ? $items->firstWhere('id', $request->integer('item')) : $items->first();

        $user = $request->user();

        return view('projects.store', [
            // Projetos em que a pessoa foi marcada para participar (pode abrir solicitação)
            'requestable' => Project::where('is_archived', false)->whereIn('id', Access::myProjects($user))->orderBy('name')->get()
                ->filter(fn (Project $p) => Access::projectLevel($user, $p) === 'participate'),
            'groups' => $items->groupBy('project.name'),
            'selected' => $selected,
            'comments' => $selected?->comments()->with(['user', 'attachments'])->orderBy('created_at')->orderBy('id')->get() ?? collect(),
            'photos' => $selected?->attachments()->whereNull('comment_id')->get() ?? collect(),
        ]);
    }
}
