<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function markRead($id)
    {
        $notification = auth()->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        $url = $notification->data['url'] ?? route('app.dashboard');

        return redirect($url);
    }

    public function markAllRead(Request $request)
    {
        auth()->user()->unreadNotifications->markAsRead();

        return back()->with('success', 'All notifications marked as read.');
    }

    public function latest()
    {
        $user = auth()->user();

        return response()->json([
            'count' => $user->unreadNotifications->count(),
            'html'  => view('notifications.items', [
                'notifications' => $user->notifications()->latest()->take(10)->get(),
            ])->render(),
        ]);
    }
}
