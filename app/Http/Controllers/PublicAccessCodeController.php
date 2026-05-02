<?php

namespace App\Http\Controllers;

use App\Models\AccessCode;
use App\Models\Event;
use App\Services\PublicAccessCodeService;
use App\Services\PublicEventDisplayLinkService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PublicAccessCodeController extends Controller
{
    public function __construct(
        private readonly PublicAccessCodeService $accessCodes,
        private readonly PublicEventDisplayLinkService $displayLinks,
    ) {}

    public function apply(Request $request, string $slug): RedirectResponse|JsonResponse
    {
        $event = Event::query()->where('slug', $slug)->where('status', 'published')->firstOrFail();
        if ($event->is_private) {
            abort(403);
        }
        if ($event->isPreEventAccessLocked()) {
            abort(403);
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:100'],
        ]);

        $displayCtx = $this->displayLinks->checkoutContext($request, $event);
        $result = $this->accessCodes->apply(
            $request,
            $event,
            (string) $validated['code'],
            $displayCtx['allowed_type_ids'],
        );

        if ($request->wantsJson()) {
            if (! $result['success']) {
                throw ValidationException::withMessages([
                    'code' => [$result['message'] ?? __('Invalid access code.')],
                ]);
            }

            /** @var AccessCode $ac */
            $ac = $result['access_code'];
            $unlockIds = array_values(array_filter(array_map('strval', (array) ($ac->unlocks_ticket_type_ids ?? []))));

            return response()->json([
                'ok' => true,
                'message' => __('Access code applied.'),
                'unlocks_ticket_type_ids' => $unlockIds,
            ]);
        }

        if (! $result['success']) {
            return redirect()->back()->with('toast_error', $result['message'] ?? __('Invalid access code.'));
        }

        return redirect()->back()->with('toast_success', __('Access code applied.'));
    }

    public function clear(Request $request, string $slug): RedirectResponse|JsonResponse
    {
        $event = Event::query()->where('slug', $slug)->where('status', 'published')->firstOrFail();
        if ($event->is_private) {
            abort(403);
        }

        $this->accessCodes->forget($request, $event);

        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'message' => __('Access code removed.')]);
        }

        return redirect()->back()->with('toast_success', __('Access code removed.'));
    }
}
