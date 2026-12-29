<?php

namespace App\Http\Controllers;

use App\Http\Requests\CompanyRequest;
use App\Models\Company;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CompanyController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('view-companies');
        $user = $request->user();
        $search = trim((string) $request->query('q'));

        $companies = Company::visibleTo($user)
            ->when(! $user->is_master, fn ($q) => $q->whereIn('id', $user->companyIdsWith('companies.view')))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('trade_name', 'like', "%{$search}%")
                ->orWhere('legal_name', 'like', "%{$search}%")
                ->orWhere('unit_label', 'like', "%{$search}%")
                ->orWhere('brand', 'like', "%{$search}%")
                ->orWhere('code', $search)
                ->when(preg_replace('/\D/', '', $search), fn ($c, $digits) => $c->orWhere('cnpj', 'like', "%{$digits}%"))))
            ->withCount('memberships')
            ->orderByRaw('unit_label is null, unit_label')->orderBy('trade_name')
            ->paginate(20)->withQueryString();

        return view('companies.index', compact('companies', 'search'));
    }

    public function create(): View
    {
        Gate::authorize('manage-platform');

        return view('companies.form', ['company' => new Company(['is_active' => true, 'timezone' => 'America/Sao_Paulo'])]);
    }

    public function store(CompanyRequest $request): RedirectResponse
    {
        $company = $this->save(new Company, $request);

        return redirect()->route('companies.show', $company)->with('status', 'Empresa cadastrada.');
    }

    public function show(Request $request, Company $company): View
    {
        $this->ensureVisible($company);

        $members = $request->user()->hasPermission('users.view', $company)
            ? $company->memberships()->with(['user', 'role'])->get()->sortBy('user.name')
            : null;

        return view('companies.show', compact('company', 'members'));
    }

    public function edit(Company $company): View
    {
        Gate::authorize('manage-platform');

        return view('companies.form', compact('company'));
    }

    public function update(CompanyRequest $request, Company $company): RedirectResponse
    {
        $this->save($company, $request);

        return redirect()->route('companies.show', $company)->with('status', 'Empresa atualizada.');
    }

    public function logo(Company $company): StreamedResponse
    {
        $this->ensureVisible($company);
        abort_unless($company->logo_path && Storage::disk('local')->exists($company->logo_path), 404);

        return Storage::disk('local')->response($company->logo_path);
    }

    // 404, e não 403: quem é de fora não descobre nem que a empresa existe
    private function ensureVisible(Company $company): void
    {
        abort_unless(Gate::allows('view-company', $company), 404);
    }

    private function save(Company $company, CompanyRequest $request): Company
    {
        return DB::transaction(function () use ($company, $request) {
            $isNew = ! $company->exists;
            $company->fill($request->safe()->except('logo'));

            if ($request->hasFile('logo')) {
                $old = $company->logo_path;
                $company->logo_path = $request->file('logo')->store('logos', 'local');
                DB::afterCommit(fn () => $old && Storage::disk('local')->delete($old));
            }

            $changes = $company->getDirty();
            $company->save();
            Audit::log($isNew ? 'company.created' : 'company.updated', $company, $company->id, $changes);

            return $company;
        });
    }
}
