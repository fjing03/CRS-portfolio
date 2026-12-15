<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Mark notifications read. The click handler sends a keepalive request before the
 * browser follows the link, and the server stores the read time. Scoped to the
 * signed-in user and safe to repeat.
 */
final class NotificationReadController extends Controller
{
    public function read(Request $request): JsonResponse
    {
        $data = $request->validate(['id' => ['required', 'integer']]);

        Notification::query()
            ->where('user_id', (int) Auth::id())
            ->whereKey((int) $data['id'])
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json(['ok' => true]);
    }
}
