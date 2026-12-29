<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Category;
use App\Models\Company;
use App\Models\TimeEntry;
use App\Models\User;
use App\Support\Staff;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ActivityController extends Controller
{
    public function index(Request $request): View|Response
    {
        $me = $this->staff($request);
        $data = $request->validate(['de' => ['nullable', 'date_format:Y-m-d'], 'ate' => ['nullable', 'date_format:Y-m-d'], 'pessoa' => ['nullable', 'integer'], 'formato' => ['nullable', 'in:csv']]);
        $tz = config('ideiadesk.timezone');
        $from = $data['de'] ?? now($tz)->subDays(13)->toDateString();
        $to = $data['ate'] ?? now($tz)->toDateString();
        // Cada um vê o próprio diário; o master pode olhar o de outra pessoa
        $person = $me->is_master && ! empty($data['pessoa']) ? User::findOrFail($data['pessoa']) : $me;

        $done = Activity::where('user_id', $person->id)->where('is_done', true)->whereBetween('happened_on', [$from, $to])->with(['company', 'category'])->get();
        // Tempo registrado dentro de chamados entra no mesmo diário
        $fromTickets = TimeEntry::where('user_id', $person->id)->whereBetween('worked_on', [$from, $to])->get();
        $tickets = \App\Models\Ticket::whereIn('id', $fromTickets->pluck('ticket_id'))->with('company')->get()->keyBy('id');

        $rows = $done->map(fn (Activity $a) => [
            'date' => $a->happened_on->toDateString(), 'description' => $a->description, 'company' => $a->company?->trade_name,
            'category' => $a->category?->name, 'minutes' => $a->minutes, 'activity' => $a, 'ticket' => null, 'order' => $a->id,
        ])->concat($fromTickets->map(fn (TimeEntry $e) => [
            'date' => $e->worked_on->toDateString(), 'description' => $e->note ?: $tickets[$e->ticket_id]->title, 'company' => $tickets[$e->ticket_id]->company->trade_name,
            'category' => null, 'minutes' => $e->minutes, 'activity' => null, 'ticket' => $tickets[$e->ticket_id], 'order' => $e->id,
        ]))->sortBy([['date', 'desc'], ['order', 'desc']])->values();

        if (($data['formato'] ?? null) === 'csv') {
            return $this->csv($rows, "atividades-{$from}-{$to}.csv");
        }

        return view('activities.index', [
            'days' => $rows->groupBy('date'),
            'total' => $rows->count(),
            'minutes' => (int) $rows->sum('minutes'),
            'pending' => Activity::where('user_id', $person->id)->where('is_done', false)->with(['company', 'category'])->orderBy('happened_on')->get(),
            'from' => $from, 'to' => $to, 'person' => $person,
            'people' => $me->is_master ? User::where('is_active', true)->where(fn ($q) => $q->where('is_master', true)
                ->orWhereHas('memberships.role', fn ($r) => $r->where('key', 'support')))->orderBy('name')->get() : collect(),
        ] + $this->options($me));
    }

    public function store(Request $request): RedirectResponse
    {
        $me = $this->staff($request);
        Activity::create($this->data($request, $me) + ['user_id' => $me->id]);

        return redirect()->route('activities.index')->with('status', 'Atividade registrada.');
    }

    public function edit(Request $request, Activity $activity): View
    {
        $me = $this->owner($request, $activity);

        return view('activities.edit', ['activity' => $activity] + $this->options($me));
    }

    public function update(Request $request, Activity $activity): RedirectResponse
    {
        $me = $this->owner($request, $activity);
        $activity->update($this->data($request, $me));

        return redirect()->route('activities.index')->with('status', 'Atividade salva.');
    }

    /** Pendência concluída passa a contar no dia em que foi feita. */
    public function done(Request $request, Activity $activity): RedirectResponse
    {
        $this->owner($request, $activity);
        $activity->update(['is_done' => true, 'happened_on' => now(config('ideiadesk.timezone'))->toDateString()]);

        return back()->with('status', 'Pendência concluída.');
    }

    public function destroy(Request $request, Activity $activity): RedirectResponse
    {
        $this->owner($request, $activity);
        $activity->delete();

        return redirect()->route('activities.index')->with('status', 'Atividade apagada.');
    }

    private function data(Request $request, User $me): array
    {
        $data = $request->validate([
            'description' => ['required', 'string', 'max:500'],
            'happened_on' => ['required', 'date_format:Y-m-d'],
            'company_id' => ['nullable', Rule::in($this->options($me)['companies']->pluck('id')->all())],
            'category_id' => ['nullable', 'exists:categories,id'],
            'minutes' => ['nullable', 'integer', 'between:1,1440'],
            'is_done' => ['required', 'boolean'],
        ]);

        return $data + ['company_id' => null, 'category_id' => null, 'minutes' => null];
    }

    private function options(User $me): array
    {
        return [
            'companies' => Company::visibleTo($me)->where('is_active', true)
                ->when(! $me->is_master, fn ($q) => $q->whereIn('id', $me->activeMemberships()->filter(fn ($m) => $m->role->key === 'support')->pluck('company_id')))
                ->orderBy('trade_name')->get(),
            'categories' => Category::options(),
        ];
    }

    private function staff(Request $request): User
    {
        abort_unless(Staff::isStaff($request->user()), 403);

        return $request->user();
    }

    private function owner(Request $request, Activity $activity): User
    {
        $me = $this->staff($request);
        abort_unless($activity->user_id === $me->id, 404);

        return $me;
    }

    private function csv($rows, string $name): Response
    {
        $safe = fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'".$v : $v;

        return response()->streamDownload(function () use ($rows, $safe) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Data', 'Atividade', 'Loja', 'Categoria', 'Minutos', 'Chamado'], ';', '"', '');
            foreach ($rows as $r) {
                fputcsv($out, array_map($safe, [CarbonImmutable::parse($r['date'])->format('d/m/Y'), $r['description'], $r['company'], $r['category'], $r['minutes'], $r['ticket']?->number]), ';', '"', '');
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
