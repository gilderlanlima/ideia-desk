<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserRequest;
use App\Models\Company;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\Audit;
use App\Support\CurrentCompany;
use App\Support\Sessions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request, CurrentCompany $current): View
    {
        Gate::authorize('view-users');
        $viewer = $request->user();
        $search = trim((string) $request->query('q'));
        $allowed = $viewer->is_master ? null : $viewer->companyIdsWith('users.view');

        $users = User::visibleTo($viewer)
            ->when($current->get(), fn ($q, $company) => $q->whereHas('memberships', fn ($m) => $m->where('company_id', $company->id)))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")))
            // Os vínculos exibidos também respeitam o isolamento
            ->with(['memberships' => fn ($q) => $q->when($allowed !== null, fn ($m) => $m->whereIn('company_id', $allowed))->with(['company', 'role'])])
            ->orderBy('name')
            ->paginate(15)->withQueryString();

        return view('users.index', compact('users', 'search'));
    }

    public function create(): View
    {
        Gate::authorize('manage-platform');

        return view('users.form', ['user' => new User(['is_active' => true])] + $this->formData());
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $user = DB::transaction(function () use ($request) {
            $user = $this->save(new User, $request);

            if ($request->filled('company_id')) {
                $membership = $user->memberships()->create($request->safe()->only(['company_id', 'role_id']) + ['ticket_scope' => 'own']);
                Audit::log('membership.saved', $membership, $membership->company_id, [
                    'user_id' => $user->id, 'role' => $membership->role()->value('key'), 'ticket_scope' => 'own',
                ]);
            }

            return $user;
        });

        return redirect()->route('users.edit', $user)->with('status', $request->filled('company_id')
            ? 'Usuário cadastrado e vinculado à empresa.'
            : 'Usuário cadastrado. Sem vínculo ele não vê nenhuma empresa: vincule abaixo.');
    }

    public function edit(User $user): View
    {
        Gate::authorize('manage-platform');
        $user->load(['memberships.company', 'memberships.role', 'memberships.extraPermissions']);

        return view('users.form', ['user' => $user] + $this->formData());
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $this->save($user, $request);

        return back()->with('status', 'Usuário atualizado.');
    }

    private function formData(): array
    {
        return [
            'companies' => Company::where('is_active', true)->orderBy('trade_name')->get(),
            'roles' => Role::orderBy('id')->get(),
            'grantable' => Permission::where('grantable', true)->get(),
        ];
    }

    private function save(User $user, UserRequest $request): User
    {
        return DB::transaction(function () use ($user, $request) {
            $data = $request->validated();
            $isNew = ! $user->exists;
            $passwordChanged = filled($data['password'] ?? null);

            $user->fill(collect($data)->only(['name', 'email', 'phone', 'is_active'])->all());
            $user->is_master = $data['is_master'];
            if ($passwordChanged) {
                $user->password = $data['password'];
            }

            $changes = $user->getDirty();
            $user->save();

            if (! $isNew && ($passwordChanged || ! $user->is_active) && ! $user->is($request->user())) {
                Sessions::endFor($user);
            }

            Audit::log($isNew ? 'user.created' : 'user.updated', $user, changes: $changes + ($passwordChanged ? ['password_changed' => true] : []));

            return $user;
        });
    }
}
