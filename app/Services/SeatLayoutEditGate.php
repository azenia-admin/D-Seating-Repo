<?php

namespace App\Services;

use App\Models\Event;
use App\Models\VenueLayout;
use Illuminate\Http\Request;

/**
 * Seat map JSON is marked locked after first publish, but organizers may still edit while the event is draft.
 * After the event goes live, editing is blocked until the organizer explicitly unlocks (session) from the seat designer.
 */
final class SeatLayoutEditGate
{
    public function sessionKey(Event $event): string
    {
        return 'seat_layout_edit_unlocked.'.(string) $event->id;
    }

    /**
     * True when save/publish/category changes should be rejected (403 / toast).
     */
    public function isEditingBlocked(Event $event, ?Request $request = null): bool
    {
        $request ??= request();

        $layout = VenueLayout::query()->where('event_id', $event->id)->first();
        if (! $layout?->isLocked()) {
            return false;
        }

        if ($event->status === 'draft') {
            return false;
        }

        return ! (bool) $request->session()->get($this->sessionKey($event), false);
    }

    public function unlock(Event $event, Request $request): void
    {
        $request->session()->put($this->sessionKey($event), true);
    }

    public function isUnlockedInSession(Event $event, ?Request $request = null): bool
    {
        $request ??= request();

        return (bool) $request->session()->get($this->sessionKey($event), false);
    }
}
