<?php

namespace App\Http\Controllers\Organizer;

use App\Http\Controllers\Concerns\AuthorizesOrganizerEvent;
use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\View\View;

class EventMeetingController extends Controller
{
    use AuthorizesOrganizerEvent;

    public function all(Event $event): View
    {
        $this->authorizeEventAccessMeetingsModule($event);

        return view('organizer.events.meetings.all', compact('event'));
    }

    public function networking(Event $event): View
    {
        $this->authorizeEventAccessMeetingsModule($event);

        return view('organizer.events.meetings.networking', compact('event'));
    }

    public function groups(Event $event): View
    {
        $this->authorizeEventAccessMeetingsModule($event);

        return view('organizer.events.meetings.groups', compact('event'));
    }

    public function hostedBuyer(Event $event): View
    {
        $this->authorizeEventAccessMeetingsModule($event);

        return view('organizer.events.meetings.hosted-buyer', compact('event'));
    }
}
