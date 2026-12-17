<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PushSubscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PushController extends Controller
{
    public function subscribe(Request $request)
    {
        $data = $request->validate([
            'endpoint' => ['required', 'url', 'max:2048'],
            'keys.p256dh' => ['required', 'string'],
            'keys.auth' => ['required', 'string'],
        ]);

        PushSubscription::where('endpoint', $data['endpoint'])
            ->where('user_id', '!=', Auth::id())
            ->delete();

        PushSubscription::where('user_id', Auth::id())
            ->where('endpoint', '!=', $data['endpoint'])
            ->delete();

        PushSubscription::updateOrCreate(
            ['user_id' => Auth::id(), 'endpoint' => $data['endpoint']],
            [
                'keys' => [
                    'p256dh' => $data['keys']['p256dh'],
                    'auth' => $data['keys']['auth'],
                ],
            ]
        );

        return response()->json(['message' => 'Notificaciones activadas'], 201);
    }

    public function unsubscribe(Request $request)
    {
        $query = PushSubscription::where('user_id', Auth::id());

        if ($request->filled('endpoint')) {
            $request->validate(['endpoint' => ['url', 'max:2048']]);
            $query->where('endpoint', $request->input('endpoint'));
        }

        $query->delete();

        return response()->json(['message' => 'Notificaciones desactivadas']);
    }
}