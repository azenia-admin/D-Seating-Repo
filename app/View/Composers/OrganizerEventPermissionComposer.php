<?php

namespace App\View\Composers;

use App\Models\Event;
use App\Models\User;
use App\Support\OrganizerPermissionBag;
use Illuminate\View\View;

/**
 * Merges {@see OrganizerPermissionBag} into organizer-facing views before @section bodies run.
 * Variables set only in the layout were not visible to child @section('content') in Blade inheritance.
 */
final class OrganizerEventPermissionComposer
{
    public function compose(View $view): void
    {
        if ($view->offsetExists('organizerPerm') && $view->offsetGet('organizerPerm') instanceof OrganizerPermissionBag) {
            return;
        }

        $event = $view->offsetExists('event') ? $view->offsetGet('event') : null;
        if (! $event instanceof Event) {
            $raw = request()->route('event');
            if (is_string($raw) && $raw !== '') {
                $event = Event::query()->find($raw);
            } elseif ($raw instanceof Event) {
                $event = $raw;
            }
        }

        $user = auth()->user();
        if (! $event instanceof Event || ! $user instanceof User) {
            $view->with('organizerPerm', null);

            return;
        }

        $view->with('organizerPerm', new OrganizerPermissionBag(
            $event,
            $user,
            (string) $event->organizer_id === (string) $user->id,
        ));
    }
}
