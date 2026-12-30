<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserGroup;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserGroupController extends Controller
{
    public function index(): View
    {
        Gate::authorize('manage-platform');

        return view('groups.index', [
            'groups' => UserGroup::with('users')->orderBy('name')->get(),
            'users' => User::where('is_active', true)->where('is_master', false)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, new UserGroup);
    }

    public function update(Request $request, UserGroup $group): RedirectResponse
    {
        return $this->save($request, $group);
    }

    public function destroy(UserGroup $group): RedirectResponse
    {
        Gate::authorize('manage-platform');
        // Sem o grupo, um projeto liberado só para ele voltaria a ficar aberto para todos
        $used = DB::table('access_grants')->where('user_group_id', $group->id)->exists();
        if ($used) {
            return back()->withErrors(['name' => "O grupo {$group->name} está liberado em algum projeto ou chamado. Retire a liberação antes de apagar."]);
        }
        Audit::log('group.deleted', $group);
        $group->delete();

        return back()->with('status', 'Grupo apagado.');
    }

    private function save(Request $request, UserGroup $group): RedirectResponse
    {
        Gate::authorize('manage-platform');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('user_groups', 'name')->ignore($group->id)],
            'users' => ['array'],
            'users.*' => ['integer', 'exists:users,id'],
        ]);
        $group->fill(['name' => $data['name']])->save();
        $group->users()->sync($data['users'] ?? []);
        Audit::log('group.saved', $group);

        return back()->with('status', "Grupo {$group->name} salvo.");
    }
}
