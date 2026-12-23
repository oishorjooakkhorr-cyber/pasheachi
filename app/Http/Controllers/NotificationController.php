<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * F16: the logged-in user's in-app notifications (the navbar bell).
 */
class NotificationController extends Controller
{
    /**
     * Newest first, with the unread count at the top.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('notifications.index', [
            'notifications' => $user->notifications()->latest()->latest('id')->paginate(15),
            'unreadCount' => $user->notifications()->unread()->count(),
        ]);
    }

    /**
     * Mark one notification as read. Only its owner may do this.
     */
    public function read(Request $request, Notification $notification): RedirectResponse
    {
        abort_unless((int) $notification->user_id === (int) $request->user()->id, 403);

        $notification->update(['is_read' => true]);

        return back();
    }

    /**
     * Mark all of the user's notifications as read.
     */
    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->notifications()->unread()->update(['is_read' => true]);

        return back()->with('status', 'All notifications marked as read.');
    }
}
