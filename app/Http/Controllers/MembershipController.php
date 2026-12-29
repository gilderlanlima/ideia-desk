<?php

namespace App\Http\Controllers;

use App\Models\Membership;
use App\Models\Permission;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class MembershipController extends Controller
{
    /** Cria o vínculo ou atualiza o que já existe com a empresa. */
    public function store(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('manage-platform');

        $data = $request->validate([
            'company_id' => ['required', Rule::exists('companies', 'id')->where('is_active', true)],
            'role_id' => ['required', Rule::exists('roles', 'id')],
            'ticket_scope' => ['required', Rule::in(['own', 'company'])],
            'permissions' => ['array'],
            'permissions.*' => [Rule::exists('permissions', 'id')->where('grantable', true)],
        ]);

        DB::transaction(function () use ($user, $data) {
            $membership = Membership::updateOrCreate(
                ['user_id' => $user->id, 'company_id' => $data['company_id']],
                ['role_id' => $data['role_id'], 'ticket_scope' => $data['ticket_scope']],
            );
            $membership->extraPermissions()->sync($data['permissions'] ?? []);

            Audit::log('membership.saved', $membership, $membership->company_id, [
                'user_id' => $user->id,
                'role' => $membership->role()->value('key'),
                'ticket_scope' => $membership->ticket_scope,
                'extra' => Permission::whereIn('id', $data['permissions'] ?? [])->pluck('key')->all(),
            ]);
        });

        return back()->with('status', 'Vínculo salvo.');
    }

    public function destroy(User $user, Membership $membership): RedirectResponse
    {
        Gate::authorize('manage-platform');
        abort_unless($membership->user_id === $user->id, 404);

        DB::transaction(function () use ($membership) {
            Audit::log('membership.removed', $membership, $membership->company_id, ['user_id' => $membership->user_id]);
            $membership->delete();
        });

        return back()->with('status', 'Vínculo removido.');
    }
}
