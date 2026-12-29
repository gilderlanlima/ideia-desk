<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Equipment;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class EquipmentController extends Controller
{
    /**
     * Suporte e gestor veem o inventário. A loja recebe só os nomes, para
     * escolher a máquina ao abrir um chamado.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $search = trim((string) $request->query('q'));
        $companyId = $request->integer('company_id');

        $items = Equipment::visibleTo($user)
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$search}%")
                ->orWhere('sector', 'like', "%{$search}%")->orWhere('serial', 'like', "%{$search}%")))
            ->with('company')->orderBy('company_id')->orderBy('name')->limit(300)->get();

        return response()->json(['data' => $items->map(function (Equipment $e) {
            $basic = ['id' => $e->id, 'company_id' => $e->company_id, 'company' => $e->company->trade_name, 'name' => $e->name,
                'type' => $e->type, 'type_label' => $e->typeLabel(), 'sector' => $e->sector, 'status' => $e->status];

            if (! Gate::allows('view', $e)) {
                return $basic;
            }

            $full = $basic + $e->only(['user_name', 'brand', 'model', 'serial', 'asset_tag', 'os', 'ip', 'notes']);
            $manage = Gate::allows('update', $e);

            return $full + ['can_edit' => $manage] + ($manage ? $e->only(['anydesk', 'teamviewer']) : []);
        })]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(Equipment::rules());
        $company = Company::visibleTo($request->user())->find($data['company_id']);
        abort_unless($company && Gate::allows('createIn', [Equipment::class, $company]), 404);

        $equipment = Equipment::create($data);
        Audit::log('equipment.created', $equipment, $company->id, ['name' => $equipment->name, 'type' => $equipment->type]);

        return response()->json(['id' => $equipment->id], 201);
    }

    public function update(Request $request, Equipment $equipment): JsonResponse
    {
        abort_unless(Gate::allows('view', $equipment), 404);
        Gate::authorize('update', $equipment);

        $equipment->fill(collect($request->validate(Equipment::rules()))->except('company_id')->all());
        Audit::log('equipment.updated', $equipment, $equipment->company_id, $equipment->getDirty());
        $equipment->save();

        return response()->json(['ok' => true]);
    }
}
