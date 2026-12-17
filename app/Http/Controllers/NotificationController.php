<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function read(Request $request, Notification $notification): RedirectResponse
    {
        abort_unless((int) $notification->user_id === $request->user()->id, 404);
        abort_if($notification->type === 'announcement' && $request->user()->needsProfileApproval(), 404);
        if (! $notification->is_read) {
            $notification->update(['is_read' => true, 'read_at' => now()]);
        }

        return back(303);
    }

    public function readAll(Request $request): RedirectResponse
    {
        Notification::query()->where('user_id', $request->user()->id)->where('is_read', false)
            ->when($request->user()->needsProfileApproval(), fn ($query) => $query->where('type', '!=', 'announcement'))
            ->update(['is_read' => true, 'read_at' => now()]);

        return back(303);
    }
}
