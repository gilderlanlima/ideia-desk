<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Support\CurrentCompany;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function __invoke(Request $request, CurrentCompany $current): View
    {
        Gate::authorize('manage-platform');
        $event = (string) $request->query('evento');

        $logs = AuditLog::with(['user', 'company'])
            ->when($current->get(), fn ($q, $company) => $q->where('company_id', $company->id))
            ->when($event !== '', fn ($q) => $q->where('event', $event))
            ->latest('id')
            ->paginate(30)->withQueryString();

        return view('audit.index', ['logs' => $logs, 'event' => $event, 'events' => AuditLog::distinct()->orderBy('event')->pluck('event')]);
    }
}
