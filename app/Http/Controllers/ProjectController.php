<?php

namespace App\Http\Controllers;

use App\Enums\TicketPriority;
use App\Models\Company;
use App\Models\Project;
use App\Models\Task;
use App\Models\Ticket;
use App\Support\CurrentCompany;
use App\Support\Access;
use App\Support\Staff;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function index(Request $request): View
    {
        $this->staffOnly($request);

        return view('projects.index', [
            'projects' => Project::visibleTo($request->user())->where('is_archived', $request->boolean('arquivados'))
                ->with('company')->withCount([
                    'tasks', 'tasks as open_count' => fn ($q) => $q->where('status', '!=', 'feito'),
                    'tickets', 'tickets as open_tickets_count' => fn ($q) => $q->whereNotIn('status', ['concluido', 'cancelado']),
                ])
                // O mais importante vem primeiro
                ->orderByRaw("case priority when 'critica' then 0 when 'urgente' then 1 when 'alta' then 2 when 'normal' then 3 else 4 end")->orderBy('name')->get(),
            'companies' => $this->companies($request),
            'archived' => $request->boolean('arquivados'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->staffOnly($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            // Projeto interno (sem empresa) é só do master
            'company_id' => [$request->user()->is_master ? 'nullable' : 'required', Rule::in($this->companies($request)->pluck('id')->all())],
            'visible_to_stores' => ['nullable', 'boolean'],
        ] + $this->appearanceRules());

        return redirect()->route('projects.show', Project::create($data));
    }

    public function show(Request $request, Project $project): View
    {
        $this->ensureVisible($request, $project);

        // Lembra se a pessoa usa a lista ou o quadro
        if (in_array($request->query('view'), ['lista', 'quadro'], true)) {
            $request->session()->put('project_view', $request->query('view'));
        }
        $board = $request->session()->get('project_view') === 'quadro';

        $search = trim((string) $request->query('q'));
        $finished = ['concluido', 'cancelado', 'resolvido'];
        $items = fn () => Ticket::visibleTo($request->user())->where('project_id', $project->id)->with(['company', 'assignee'])
            ->withCount(['comments', 'attachments'])
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', "%{$search}%")->orWhere('description', 'like', "%{$search}%")));

        // A ordem arrastada manda; quem ainda não foi arrastado segue o nome (Loja 2 antes de Loja 10)
        $open = $items()->whereNotIn('status', $finished)->get()
            ->sort(fn (Ticket $a, Ticket $b) => [$a->project_position ?? PHP_INT_MAX] <=> [$b->project_position ?? PHP_INT_MAX] ?: strnatcasecmp($a->title, $b->title))
            ->values();

        $selected = $request->integer('item')
            ? Ticket::visibleTo($request->user())->where('project_id', $project->id)->with(['company', 'assignee', 'requester'])->find($request->integer('item'))
            : null;

        $columns = [];
        if ($board) {
            foreach (ProjectItemController::COLUMNS as $key => [, $statuses]) {
                $query = $items()->whereIn('status', $statuses);
                $columns[$key] = $key === 'done'
                    ? $query->latest('updated_at')->limit(30)->get()
                    : $query->get()->sort(fn (Ticket $a, Ticket $b) => [$a->project_position ?? PHP_INT_MAX] <=> [$b->project_position ?? PHP_INT_MAX] ?: strnatcasecmp($a->title, $b->title))->values();
            }
        }

        return view('projects.show', [
            'board' => $board,
            'columns' => $columns,
            'search' => $search,
            'open' => $open,
            // Os concluídos podem ser centenas: paginados embaixo da lista
            'done' => $items()->whereIn('status', $finished)->latest('created_at')->paginate(25)->withQueryString(),
            'project' => $project->load('company'),
            'tasks' => $project->tasks()->with('assignee')->orderBy('position')->orderBy('id')->get(),
            'members' => $project->members(),
            'companies' => $project->company_id ? collect() : $this->companies($request),
            'selected' => $selected,
            'comments' => $selected?->comments()->with(['user', 'attachments'])->orderBy('created_at')->orderBy('id')->get() ?? collect(),
            'photos' => $selected?->attachments()->whereNull('comment_id')->get() ?? collect(),
        ]);
    }

    public function archive(Request $request, Project $project): RedirectResponse
    {
        $this->ensureVisible($request, $project);
        $project->update(['is_archived' => ! $project->is_archived]);

        return redirect()->route('projects.index')->with('status', $project->is_archived ? 'Projeto arquivado.' : 'Projeto reativado.');
    }

    public function shareWithStores(Request $request, Project $project): RedirectResponse
    {
        $this->ensureVisible($request, $project);
        $project->update(['visible_to_stores' => ! $project->visible_to_stores]);

        return redirect()->route('projects.show', $project)->with('status', $project->visible_to_stores
            ? 'Cada loja passa a ver os itens dela, com o histórico.' : 'O projeto voltou a ser só da equipe.');
    }

    public function appearance(Request $request, Project $project): RedirectResponse
    {
        $this->ensureVisible($request, $project);
        $project->update($request->validate($this->appearanceRules()));

        return redirect()->route('projects.show', $project)->with('status', 'Cor e importância salvas.');
    }

    private function appearanceRules(): array
    {
        return ['color' => ['sometimes', Rule::in(array_keys(Project::COLORS))], 'priority' => ['sometimes', Rule::enum(TicketPriority::class)]];
    }

    public function storeTask(Request $request, Project $project): RedirectResponse
    {
        $this->ensureVisible($request, $project);
        $data = $this->taskData($request, $project);
        $task = new Task($data + ['project_id' => $project->id, 'position' => (int) $project->tasks()->max('position') + 1]);
        $task->moveTo($data['status']);
        $task->save();

        return redirect()->route('projects.show', $project)->with('status', 'Tarefa criada.');
    }

    public function editTask(Request $request, Task $task): View
    {
        $this->ensureVisible($request, $task->project);

        return view('tasks.edit', ['task' => $task, 'members' => $task->project->members()]);
    }

    public function updateTask(Request $request, Task $task): RedirectResponse
    {
        $this->ensureVisible($request, $task->project);
        $data = $this->taskData($request, $task->project);
        $task->fill($data)->moveTo($data['status']);
        $task->save();

        return redirect()->route('projects.show', $task->project)->with('status', 'Tarefa salva.');
    }

    /** Arrastar no quadro: muda a coluna e grava a ordem. */
    public function moveTask(Request $request, Task $task)
    {
        $this->ensureVisible($request, $task->project);
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Task::STATUSES))],
            'order' => ['required', 'array', 'max:500'], 'order.*' => ['integer'],
        ]);

        DB::transaction(function () use ($task, $data) {
            $task->moveTo($data['status']);
            $task->save();
            foreach ($data['order'] as $position => $id) {
                Task::where('project_id', $task->project_id)->whereKey($id)->update(['position' => $position]);
            }
        });

        return response()->json(['ok' => true]);
    }

    public function calendar(Request $request, CurrentCompany $current): View
    {
        $this->staffOnly($request);
        $month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->query('mes')) ? $request->query('mes') : now(config('ideiadesk.timezone'))->format('Y-m');
        $first = CarbonImmutable::parse("{$month}-01", config('ideiadesk.timezone'));
        $start = $first->startOfWeek(CarbonImmutable::SUNDAY);
        $end = $first->endOfMonth()->endOfWeek(CarbonImmutable::SATURDAY);
        $range = [$start->toDateString(), $end->toDateString()];

        $tasks = Task::whereIn('project_id', Project::visibleTo($request->user())->where('is_archived', false)->select('id'))
            ->whereBetween('due_date', $range)->get()
            ->map(fn (Task $t) => ['date' => $t->due_date->toDateString(), 'title' => $t->title, 'url' => route('tasks.edit', $t), 'done' => $t->status === 'feito', 'type' => 'task']);
        $tickets = Ticket::visibleTo($request->user())->whereIn('company_id', $current->ids())->whereBetween('due_date', $range)->get()
            ->map(fn (Ticket $t) => ['date' => $t->due_date->toDateString(), 'title' => $t->title, 'url' => route('tickets.show', $t), 'done' => $t->status->isFinished(), 'type' => 'ticket']);

        return view('projects.calendar', ['first' => $first, 'start' => $start, 'end' => $end, 'events' => $tasks->concat($tickets)->groupBy('date')]);
    }

    private function taskData(Request $request, Project $project): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', Rule::in(array_keys(Task::STATUSES))],
            'priority' => ['required', Rule::in(array_keys(Task::PRIORITIES))],
            'assignee_id' => ['nullable', Rule::in($project->members()->pluck('id')->all())],
            'due_date' => ['nullable', 'date_format:Y-m-d'],
        ]) + ['assignee_id' => null, 'due_date' => null, 'description' => null];
    }

    private function companies(Request $request)
    {
        $user = $request->user();

        return Company::visibleTo($user)->where('is_active', true)
            ->when(! $user->is_master, fn ($q) => $q->whereIn('id', $user->activeMemberships()->filter(fn ($m) => $m->role->key === 'support')->pluck('company_id')))
            ->orderBy('trade_name')->get();
    }

    private function staffOnly(Request $request): void
    {
        abort_unless(Staff::isStaff($request->user()), 403);
    }

    private function ensureVisible(Request $request, Project $project): void
    {
        // Quem foi marcado só para ver não altera o projeto
        abort_if(! $request->isMethod('GET') && in_array(Access::projectLevel($request->user(), $project), ['view', 'none'], true), 403);
        abort_unless(Staff::isStaff($request->user()) && Project::visibleTo($request->user())->whereKey($project->id)->exists(), 404);
    }
}
