<?php

namespace App\Http\Controllers\Api;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Company;
use App\Models\Equipment;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\TicketComment;
use App\Services\TicketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TicketController extends Controller
{
    public function __construct(private TicketService $tickets) {}

    public function index(Request $request): JsonResponse
    {
        $view = (string) $request->query('view', 'abertos');
        $search = trim((string) $request->query('q'));
        $finished = [TicketStatus::Concluido, TicketStatus::Cancelado];
        $base = fn () => Ticket::visibleTo($request->user())
            ->when($request->integer('company_id'), fn ($q, $id) => $q->where('company_id', $id));

        $page = $base()
            ->when($view === 'abertos', fn ($q) => $q->whereNotIn('status', $finished))
            ->when($view === 'aguardando', fn ($q) => $q->where('status', TicketStatus::AguardandoSolicitante))
            ->when($view === 'concluidos', fn ($q) => $q->whereIn('status', $finished))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('number', 'like', "%{$search}%")->orWhere('title', 'like', "%{$search}%")))
            ->with(['company', 'requester', 'assignee'])
            ->orderByRaw("status in ('concluido','cancelado'), priority not in ('urgente','critica'), updated_at desc")
            ->paginate(20);

        $open = $base()->whereNotIn('status', $finished);

        return response()->json([
            'data' => collect($page->items())->map(fn (Ticket $t) => $this->summary($t)),
            'next_page' => $page->hasMorePages() ? $page->currentPage() + 1 : null,
            'counts' => [
                'open' => (clone $open)->count(),
                'urgent' => (clone $open)->whereIn('priority', ['urgente', 'critica'])->count(),
                'waiting' => (clone $open)->where('status', TicketStatus::AguardandoSolicitante)->count(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'company_id' => ['required', 'integer'],
            'title' => ['required', 'string', 'max:180'],
            'description' => ['required', 'string', 'max:10000'],
            'urgent' => ['required', 'boolean'],
            'equipment_id' => ['nullable', Rule::exists('equipment', 'id')->where('company_id', (int) $request->input('company_id'))],
            'category_id' => ['nullable', Rule::exists('categories', 'id')->where('is_active', true)],
        ] + Ticket::PHOTO_RULES);

        $company = Company::visibleTo($request->user())->find($data['company_id']);
        abort_unless($company && Gate::allows('createIn', [Ticket::class, $company]), 404);

        $ticket = $this->tickets->open($company, $request->user(), $data['title'], $data['description'], (bool) $data['urgent'],
            $request->file('photos', []), isset($data['equipment_id']) ? (int) $data['equipment_id'] : null,
            isset($data['category_id']) ? (int) $data['category_id'] : null);

        return response()->json(['id' => $ticket->id, 'number' => $ticket->number], 201);
    }

    public function show(Request $request, Ticket $ticket): JsonResponse
    {
        $this->ensureVisible($ticket);
        $user = $request->user();
        $attends = Gate::allows('attend', $ticket);
        $ticket->load(['company', 'requester', 'assignee', 'equipment']);
        $photos = fn ($items) => $items->filter->isImage()->map(fn ($p) => ['id' => $p->id, 'path' => "tickets/{$ticket->id}/photos/{$p->id}"])->values();

        return response()->json($this->summary($ticket) + [
            'description' => $ticket->description,
            'due_date' => $ticket->due_date?->format('Y-m-d'),
            'resolved_at' => $ticket->resolved_at?->toIso8601String(),
            'equipment' => $ticket->equipment?->name,
            'category' => $ticket->category?->name,
            'category_id' => $ticket->category_id,
            'sla' => $ticket->slaState(),
            'assignee_id' => $ticket->assignee_id,
            'photos' => $photos($ticket->attachments()->whereNull('comment_id')->get()),
            'timeline' => $ticket->timeline(Gate::allows('seeInternal', $ticket))->map(fn ($item) => $item instanceof TicketComment
                ? [
                    'key' => "c{$item->id}", 'kind' => 'message', 'author' => $item->user->name, 'mine' => $item->user_id === $user->id,
                    'sent' => $ticket->isSentSide($item, $user), 'internal' => $item->is_internal, 'body' => $item->body,
                    'photos' => $photos($item->attachments), 'at' => $item->created_at->toIso8601String(),
                ]
                : ['key' => "e{$item->id}", 'kind' => 'event', 'author' => $item->user->name, 'body' => $item->description, 'at' => $item->created_at->toIso8601String()]),
            'can' => [
                'comment' => Gate::allows('comment', $ticket),
                'attend' => $attends,
                'confirm' => Gate::allows('confirm', $ticket),
            ],
            'attendants' => $attends ? $ticket->attendants()->map(fn ($u) => ['value' => $u->id, 'label' => $u->name]) : [],
            // Códigos de acesso remoto só para quem atende
            'machines' => $attends ? $ticket->remoteMachines()->map(fn (Equipment $e) => [
                'id' => $e->id, 'name' => $e->name, 'anydesk' => $e->anydesk, 'teamviewer' => $e->teamviewer, 'current' => $e->id === $ticket->equipment_id,
            ]) : [],
        ]);
    }

    public function comment(Request $request, Ticket $ticket): JsonResponse
    {
        $this->ensureVisible($ticket);
        Gate::authorize('comment', $ticket);

        $data = $request->validate(['body' => ['nullable', 'required_without:photos', 'string', 'max:10000'], 'internal' => ['boolean']] + Ticket::PHOTO_RULES);
        $internal = $request->boolean('internal') && Gate::allows('attend', $ticket);
        $this->tickets->comment($ticket, $request->user(), $data['body'] ?? null, $internal, $request->file('photos', []));

        return response()->json(['ok' => true], 201);
    }

    public function update(Request $request, Ticket $ticket): JsonResponse
    {
        $this->ensureVisible($ticket);
        Gate::authorize('attend', $ticket);

        $data = $request->validate([
            'status' => ['required', Rule::enum(TicketStatus::class)],
            'priority' => ['required', Rule::enum(TicketPriority::class)],
            'assignee_id' => ['nullable', Rule::in($ticket->attendants()->pluck('id')->all())],
            'due_date' => ['nullable', 'date_format:Y-m-d'],
            'category_id' => ['nullable', 'exists:categories,id'],
        ]);
        $this->tickets->update($ticket, $request->user(), $data + ['assignee_id' => null, 'due_date' => null]);

        return response()->json(['ok' => true]);
    }

    public function assume(Request $request, Ticket $ticket): JsonResponse
    {
        $this->ensureVisible($ticket);
        Gate::authorize('attend', $ticket);
        abort_if($ticket->status->isFinished(), 403);
        $this->tickets->assume($ticket, $request->user());

        return response()->json(['ok' => true]);
    }

    public function confirm(Request $request, Ticket $ticket): JsonResponse
    {
        $this->ensureVisible($ticket);
        Gate::authorize('confirm', $ticket);
        $solved = $request->validate(['solved' => ['required', 'boolean']])['solved'];
        $this->tickets->moveTo($ticket, $request->user(), $solved ? TicketStatus::Concluido : TicketStatus::Aberto);

        return response()->json(['ok' => true]);
    }

    public function photo(Ticket $ticket, TicketAttachment $attachment): StreamedResponse
    {
        $this->ensureVisible($ticket);
        abort_unless($attachment->ticket_id === $ticket->id, 404);
        abort_if($attachment->comment?->is_internal && ! Gate::allows('seeInternal', $ticket), 404);

        return Storage::disk('local')->response($attachment->path, $attachment->name);
    }

    private function ensureVisible(Ticket $ticket): void
    {
        abort_unless(Gate::allows('view', $ticket), 404);
    }

    private function summary(Ticket $t): array
    {
        return [
            'id' => $t->id,
            'number' => $t->number,
            'title' => $t->title,
            'status' => ['value' => $t->status->value, 'label' => $t->status->label(), 'finished' => $t->status->isFinished()],
            'priority' => ['value' => $t->priority->value, 'label' => $t->priority->label(), 'urgent' => $t->priority->color() === 'danger'],
            'company' => $t->company->trade_name,
            'requester' => $t->requester->name,
            'assignee' => $t->assignee?->name,
            'created_at' => $t->created_at->toIso8601String(),
        ];
    }
}
