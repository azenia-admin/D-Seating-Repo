<?php

namespace App\Http\Middleware;

use App\Models\Event;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureEventModuleEnabled
{
    /**
     * Block organizer access when an event module is disabled.
     *
     * Additive/backward-compatible rule:
     * - If event.modules is empty/null, we allow access (legacy events / migrations).
     * - If a module key is present, access is allowed.
     */
    public function handle(Request $request, Closure $next, string $moduleKey): Response
    {
        /** @var mixed $eventParam */
        $eventParam = $request->route('event');

        $event = null;
        if ($eventParam instanceof Event) {
            $event = $eventParam;
        } elseif (is_string($eventParam) && $eventParam !== '') {
            $event = Event::query()->whereKey($eventParam)->first();
        }

        if (! $event) {
            return $next($request);
        }

        $modules = is_array($event->modules) ? $event->modules : [];
        if (count($modules) < 1) {
            return $next($request);
        }

        if (! in_array($moduleKey, $modules, true)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'This module is not enabled for this event.'], 403);
            }

            return redirect()
                ->back()
                ->with('toast_error', 'This module is not enabled for this event.');
        }

        return $next($request);
    }
}

