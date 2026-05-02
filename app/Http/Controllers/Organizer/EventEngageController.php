<?php

namespace App\Http\Controllers\Organizer;

use App\Http\Controllers\Concerns\AuthorizesOrganizerEvent;
use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\View\View;

class EventEngageController extends Controller
{
    use AuthorizesOrganizerEvent;

    public function contactLists(Event $event): View
    {
        $this->authorizeEventAccessEngageModule($event);

        return view('organizer.events.engage.contact-lists', compact('event'));
    }

    public function pushNotifications(Event $event): View
    {
        $this->authorizeEventAccessEngageModule($event);

        return view('organizer.events.engage.push-notifications', compact('event'));
    }

    public function emails(Event $event): View
    {
        $this->authorizeEventAccessEngageModule($event);

        return view('organizer.events.engage.emails', compact('event'));
    }

    public function gamification(Event $event): View
    {
        $this->authorizeEventAccessEngageModule($event);

        return view('organizer.events.engage.gamification', compact('event'));
    }

    public function surveys(Event $event): View
    {
        $this->authorizeEventAccessEngageModule($event);

        return view('organizer.events.engage.surveys', compact('event'));
    }

    public function ceCredits(Event $event): View
    {
        $this->authorizeEventAccessEngageModule($event);

        return view('organizer.events.engage.ce-credits', compact('event'));
    }
}
