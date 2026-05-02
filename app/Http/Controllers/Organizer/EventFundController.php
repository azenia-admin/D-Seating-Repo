<?php

namespace App\Http\Controllers\Organizer;

use App\Http\Controllers\Concerns\AuthorizesOrganizerEvent;
use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\View\View;

class EventFundController extends Controller
{
    use AuthorizesOrganizerEvent;

    public function items(Event $event): View
    {
        $this->authorizeEventAccessFundModule($event);

        return view('organizer.events.fund.items', compact('event'));
    }

    public function donors(Event $event): View
    {
        $this->authorizeEventAccessFundModule($event);

        return view('organizer.events.fund.donors', compact('event'));
    }

    public function settings(Event $event): View
    {
        $this->authorizeEventAccessFundModule($event);

        return view('organizer.events.fund.settings', compact('event'));
    }
}
