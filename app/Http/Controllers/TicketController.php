<?php

namespace App\Http\Controllers;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Company;
use App\Models\Equipment;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\User;
use App\Services\TicketService;
use App\Support\CurrentCompany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TicketController extends Controller
{
    public const VIEWS = ['abertos' => 'Em aberto', 'aguardando' => 'Aguardando resposta', 'concluidos' => 'Encerrados', 'todos' => 'Todos'];

    private const PHOTOS = [
        'photos' => ['array', 'max:6'],
        'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:8192', 'dimensions:max_width=8000,max_height=8000'],
    ];

    public function __construct(private TicketService $tickets) {}

    public function index(Request $request, CurrentCompany $current): View
    {
        $view = array_key_exists($request->query('ver'), self::VIEWS) ? $request->query('ver') : 'abertos';
        $search = trim((string) $request->query('q'));
        $finished = [TicketStatus::Concluido, TicketStatus::Cancelado];

        $tickets = Ticket::visibleTo($request->user())
            ->whereIn('company_id', $current->ids())
            ->when($view === 'abertos', fn ($q) => $q->whereNotIn('status', $finished))
            ->when($view === 'aguardando', fn ($q) => $q->where('status', TicketStatus::AguardandoSolicitante))
            ->when($view === 'concluidos', fn ($q) => $q->whereIn('status', $finished))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('number', 'like', "%{$search}%")
                ->orWhere('title', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")))
            ->with(['company', 'requester', 'assignee'])
            // Urgentes primeiro enquanto estão em aberto
            ->orderByRaw("status in ('concluido','cancelado'), priority not in ('urgente','critica'), updated_at desc")
            ->paginate(20)->withQueryString();

        return view('tickets.index', compact('tickets', 'view', 'search'));
    }

    public function create(Request $request, CurrentCompany $current): View
    {
        $companies = $this->companiesToOpen($request->user(), $current);
        abort_if($companies->isEmpty(), 403);

        return view('tickets.create', [
            'companies' => $companies,
            'selected' => $current->get()?->id,
            'equipment' => Equipment::whereIn('company_id', $companies->pluck('id'))->where('status', '!=', 'baixado')->orderBy('name')->get()->groupBy('company_id'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'company_id' => ['required', 'integer'],
            'title' => ['required', 'string', 'max:180'],
            'description' => ['required', 'string', 'max:10000'],
            'urgent' => ['required', 'boolean'],
            'equipment_id' => ['nullable', Rule::exists('equipment', 'id')->where('company_id', (int) $request->input('company_id'))],
        ] + self::PHOTOS);

        $company = Company::visibleTo($request->user())->find($data['company_id']);
        abort_unless($company && Gate::allows('createIn', [Ticket::class, $company]), 404);

        $ticket = $this->tickets->open($company, $request->user(), $data['title'], $data['description'],
            (bool) $data['urgent'], $request->file('photos', []), isset($data['equipment_id']) ? (int) $data['equipment_id'] : null);

        return redirect()->route('tickets.show', $ticket)->with('status', "Chamado {$ticket->number} aberto. Acompanhe por aqui.");
    }

    public function show(Request $request, Ticket $ticket): View
    {
        $this->ensureVisible($ticket);
        $internal = Gate::allows('seeInternal', $ticket);
        $ticket->load(['company', 'requester', 'assignee', 'equipment']);

        $comments = $ticket->comments()->with(['user', 'attachments'])->when(! $internal, fn ($q) => $q->where('is_internal', false))->get();
        $events = $ticket->events()->with('user')->get();
        // Comentários e eventos na mesma linha do tempo
        $timeline = $comments->concat($events)->sortBy(fn ($item) => [$item->created_at->timestamp, $item instanceof \App\Models\TicketComment, $item->id])->values();

        return view('tickets.show', [
            'ticket' => $ticket,
            'timeline' => $timeline,
            'photos' => $ticket->attachments()->whereNull('comment_id')->get(),
            // Quem atende vê os códigos das máquinas da loja sem sair do chamado
            'machines' => Gate::allows('attend', $ticket)
                ? Equipment::where('company_id', $ticket->company_id)->where('status', '!=', 'baixado')
                    ->where(fn ($q) => $q->whereNotNull('anydesk')->orWhereNotNull('teamviewer'))->orderBy('name')->get()
                    ->sortBy(fn ($e) => $e->id === $ticket->equipment_id ? 0 : 1)
                : collect(),
            'attendants' => Gate::allows('attend', $ticket) ? $this->attendants($ticket) : collect(),
        ]);
    }

    public function comment(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->ensureVisible($ticket);
        Gate::authorize('comment', $ticket);

        $data = $request->validate(['body' => ['nullable', 'required_without:photos', 'string', 'max:10000'], 'internal' => ['boolean']] + self::PHOTOS);
        $internal = $request->boolean('internal') && Gate::allows('attend', $ticket);

        $this->tickets->comment($ticket, $request->user(), $data['body'] ?? null, $internal, $request->file('photos', []));

        // Volta direto para o fim da conversa
        return redirect()->to(route('tickets.show', $ticket).'#resposta')->with('status', $internal ? 'Nota interna registrada.' : 'Resposta enviada.');
    }

    public function update(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->ensureVisible($ticket);
        Gate::authorize('attend', $ticket);

        $data = $request->validate([
            'status' => ['required', Rule::enum(TicketStatus::class)],
            'priority' => ['required', Rule::enum(TicketPriority::class)],
            'assignee_id' => ['nullable', Rule::in($this->attendants($ticket)->pluck('id')->all())],
            'due_date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $this->tickets->update($ticket, $request->user(), $data + ['assignee_id' => null, 'due_date' => null]);

        return redirect()->route('tickets.show', $ticket)->with('status', 'Chamado atualizado.');
    }

    public function assume(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->ensureVisible($ticket);
        Gate::authorize('attend', $ticket);
        abort_if($ticket->status->isFinished(), 403);

        $this->tickets->assume($ticket, $request->user());

        return redirect()->route('tickets.show', $ticket)->with('status', 'Chamado com você.');
    }

    public function confirm(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->ensureVisible($ticket);
        Gate::authorize('confirm', $ticket);

        $solved = $request->validate(['solved' => ['required', 'boolean']])['solved'];
        $this->tickets->moveTo($ticket, $request->user(), $solved ? TicketStatus::Concluido : TicketStatus::Aberto);

        return redirect()->route('tickets.show', $ticket)->with('status', $solved ? 'Chamado concluído. Obrigado!' : 'Chamado reaberto.');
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

    private function companiesToOpen(User $user, CurrentCompany $current)
    {
        return $current->available()->filter(fn (Company $c) => Gate::allows('createIn', [Ticket::class, $c]))->values();
    }

    /** Quem pode ser responsável: masters e o suporte daquela empresa. */
    private function attendants(Ticket $ticket)
    {
        return User::where('is_active', true)
            ->where(fn ($q) => $q->where('is_master', true)->orWhereHas('memberships', fn ($m) => $m
                ->where('company_id', $ticket->company_id)->whereHas('role', fn ($r) => $r->where('key', 'support'))))
            ->orderBy('name')->get();
    }
}
