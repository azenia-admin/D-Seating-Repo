<?php

namespace App\Http\Controllers\Organizer;

use App\Http\Controllers\Concerns\AuthorizesOrganizerEvent;
use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\View\View;

class EventAuctionController extends Controller
{
    use AuthorizesOrganizerEvent;

    public function items(Event $event): View
    {
        $this->authorizeEventAccessAuctionModule($event);

        return view('organizer.events.auction.items', compact('event'));
    }

    public function bidders(Event $event): View
    {
        $this->authorizeEventAccessAuctionModule($event);

        return view('organizer.events.auction.bidders', compact('event'));
    }

    public function settings(Event $event): View
    {
        $this->authorizeEventAccessAuctionModule($event);

        return view('organizer.events.auction.settings', compact('event'));
    }
}
