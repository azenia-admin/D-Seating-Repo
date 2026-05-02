<?php

namespace App\Http\Controllers\Organizer;

use App\Http\Controllers\Concerns\AuthorizesOrganizerEvent;
use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\View\View;

class EventDonationController extends Controller
{
    use AuthorizesOrganizerEvent;

    public function activity(Event $event): View
    {
        $this->authorizeEventAccessDonationsModule($event);

        return view('organizer.events.donations.activity', compact('event'));
    }

    public function settings(Event $event): View
    {
        $this->authorizeEventAccessDonationsModule($event);

        return view('organizer.events.donations.settings', compact('event'));
    }
}
