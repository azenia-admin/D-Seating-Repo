<?php

namespace App\Http\Controllers\Organizer;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        $userId = (string) $user->id;
        $events = Event::query()
            ->where(function ($q) use ($userId): void {
                $q->where('organizer_id', $userId)
                    ->orWhereIn('id', function ($sub) use ($userId): void {
                        $sub->select('event_id')
                            ->from('event_team_members')
                            ->where('user_id', $userId)
                            ->whereNotNull('accepted_at')
                            ->whereNull('revoked_at');
                    });
            })
            ->get(['id', 'organizer_id']);

        if ($events->isNotEmpty()) {
            $allowed = false;
            foreach ($events as $event) {
                if (Gate::forUser($user)->allows('viewEventAnalytics', $event)) {
                    $allowed = true;
                    break;
                }
            }
            abort_unless($allowed, 403);
        }

        return view('organizer.analytics');
    }
}
