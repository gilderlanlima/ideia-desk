<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        return view('notifications.index', ['notifications' => $request->user()->notifications()->paginate(20)]);
    }

    public function count(Request $request): JsonResponse
    {
        $unread = $request->user()->unreadNotifications();

        return response()->json(['unread' => (clone $unread)->count(), 'latest' => $unread->first()?->data]);
    }

    public function open(Request $request, string $notification): RedirectResponse
    {
        $item = $request->user()->notifications()->findOrFail($notification);
        $item->markAsRead();
        $ticket = Ticket::visibleTo($request->user())->find($item->data['ticket_id']);

        return $ticket ? redirect()->route('tickets.show', $ticket) : redirect()->route('notifications.index');
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back();
    }
}
