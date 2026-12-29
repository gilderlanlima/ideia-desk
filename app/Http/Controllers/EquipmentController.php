<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Equipment;
use App\Models\Ticket;
use App\Support\Audit;
use App\Support\CurrentCompany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EquipmentController extends Controller
{
    public function index(Request $request, CurrentCompany $current): View
    {
        Gate::authorize('viewAny', Equipment::class);
        $search = trim((string) $request->query('q'));
        $type = (string) $request->query('tipo');

        $base = Equipment::visibleTo($request->user())->whereIn('company_id', $this->companiesSeen($request, $current));

        $items = (clone $base)
            ->when(isset(Equipment::TYPES[$type]), fn ($q) => $q->where('type', $type))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$search}%")->orWhere('serial', 'like', "%{$search}%")
                ->orWhere('asset_tag', 'like', "%{$search}%")->orWhere('user_name', 'like', "%{$search}%")
                ->orWhere('anydesk', 'like', "%{$search}%")->orWhere('teamviewer', 'like', "%{$search}%")))
            ->with('company')->orderBy('company_id')->orderBy('type')->orderBy('name')
            ->paginate(30)->withQueryString();

        return view('equipment.index', [
            'items' => $items,
            'search' => $search,
            'type' => $type,
            'byType' => (clone $base)->selectRaw('type, count(*) total')->groupBy('type')->pluck('total', 'type'),
            'canCreate' => $this->companiesToManage($request, $current)->isNotEmpty(),
        ]);
    }

    public function create(Request $request, CurrentCompany $current): View
    {
        $companies = $this->companiesToManage($request, $current);
        abort_if($companies->isEmpty(), 403);

        return view('equipment.form', [
            'equipment' => new Equipment(['company_id' => $current->get()?->id ?? (int) $request->query('loja'), 'type' => 'computador']),
            'companies' => $companies,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $company = Company::visibleTo($request->user())->find($data['company_id']);
        abort_unless($company && Gate::allows('createIn', [Equipment::class, $company]), 404);

        $equipment = Equipment::create($data);
        Audit::log('equipment.created', $equipment, $company->id, ['name' => $equipment->name, 'type' => $equipment->type]);

        // "Salvar e cadastrar outro" agiliza o inventário de uma loja inteira
        return $request->boolean('another')
            ? redirect()->route('equipment.create', ['loja' => $company->id])->with('status', "{$equipment->name} cadastrado. Cadastre o próximo.")
            : redirect()->route('equipment.show', $equipment)->with('status', 'Equipamento cadastrado.');
    }

    public function show(Request $request, Equipment $equipment): View
    {
        abort_unless(Gate::allows('view', $equipment), 404);

        return view('equipment.show', [
            'equipment' => $equipment->load('company'),
            'tickets' => Ticket::visibleTo($request->user())->where('equipment_id', $equipment->id)->with(['company', 'requester'])->latest()->get(),
        ]);
    }

    public function edit(Request $request, Equipment $equipment): View
    {
        abort_unless(Gate::allows('view', $equipment), 404);
        Gate::authorize('update', $equipment);

        return view('equipment.form', ['equipment' => $equipment, 'companies' => collect([$equipment->company])]);
    }

    public function update(Request $request, Equipment $equipment): RedirectResponse
    {
        abort_unless(Gate::allows('view', $equipment), 404);
        Gate::authorize('update', $equipment);

        // A loja não muda depois: chamados antigos continuam apontando para o lugar certo
        $equipment->fill(collect($this->validated($request))->except('company_id')->all());
        Audit::log('equipment.updated', $equipment, $equipment->company_id, $equipment->getDirty());
        $equipment->save();

        return redirect()->route('equipment.show', $equipment)->with('status', 'Equipamento atualizado.');
    }

    private function validated(Request $request): array
    {
        $text = fn (int $max) => ['nullable', 'string', "max:{$max}"];

        return $request->validate([
            'company_id' => ['required', 'integer'],
            'type' => ['required', Rule::in(array_keys(Equipment::TYPES))],
            'name' => ['required', 'string', 'max:120'],
            'status' => ['required', Rule::in(array_keys(Equipment::STATUSES))],
            'sector' => $text(80), 'user_name' => $text(120), 'brand' => $text(80), 'model' => $text(120),
            'serial' => $text(80), 'asset_tag' => $text(40), 'os' => $text(80), 'notes' => $text(5000),
            'anydesk' => ['nullable', 'string', 'max:60', 'regex:/^[\w @.\-]+$/'],
            'teamviewer' => ['nullable', 'string', 'max:60', 'regex:/^[\d ]+$/'],
            'ip' => ['nullable', 'ip'],
            'purchased_at' => ['nullable', 'date_format:Y-m-d'],
            'warranty_until' => ['nullable', 'date_format:Y-m-d'],
        ]);
    }

    private function companiesSeen(Request $request, CurrentCompany $current): array
    {
        return $current->available()->whereIn('id', $current->ids())
            ->filter(fn (Company $c) => $request->user()->is_master || in_array($request->user()->membershipFor($c)?->role->key, ['support', 'manager'], true))
            ->pluck('id')->all();
    }

    private function companiesToManage(Request $request, CurrentCompany $current)
    {
        return $current->available()->filter(fn (Company $c) => Gate::allows('createIn', [Equipment::class, $c]))->values();
    }
}
