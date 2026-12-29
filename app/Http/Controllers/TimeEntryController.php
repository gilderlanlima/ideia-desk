<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TimeEntryController extends Controller
{
    public function __invoke(Request $request, Ticket $ticket): RedirectResponse
    {
        abort_unless(Gate::allows('view', $ticket), 404);
        Gate::authorize('attend', $ticket);

        $data = $request->validate([
            'minutes' => ['required', 'integer', 'between:1,1440'],
            'worked_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now(config('ideiadesk.timezone'))->toDateString()],
            'note' => ['nullable', 'string', 'max:200'],
        ]);
        $ticket->timeEntries()->create($data + ['company_id' => $ticket->company_id, 'user_id' => $request->user()->id]);

        return redirect()->route('tickets.show', $ticket)->with('status', 'Tempo registrado.');
    }
}
