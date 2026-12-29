<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'unread' => $request->user()->unreadNotifications()->count(),
            'data' => $request->user()->notifications()->limit(50)->get()->map(fn ($n) => [
                'id' => $n->id, 'read' => (bool) $n->read_at, 'at' => $n->created_at->toIso8601String(),
            ] + $n->data),
        ]);
    }

    public function read(Request $request): JsonResponse
    {
        $data = $request->validate(['ticket_id' => ['nullable', 'integer']]);
        $request->user()->unreadNotifications()
            ->when($data['ticket_id'] ?? null, fn ($q, $id) => $q->where('data->ticket_id', $id))
            ->update(['read_at' => now()]);

        return response()->json(['ok' => true]);
    }
}
