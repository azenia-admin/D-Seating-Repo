<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse|JsonResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $request->session()->flash('success', 'Logged in successfully');

        $redirect = redirect()->intended(route('organizer.dashboard', absolute: false));

        if ($request->expectsJson()) {
            return response()->json([
                'redirect' => $redirect->getTargetUrl(),
                'message' => __('Logged in successfully'),
            ]);
        }

        return $redirect;
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        // Keep sessions stable across guards; do not invalidate the whole session.
        $request->session()->regenerateToken();

        $request->session()->flash('success', 'Logged out successfully');

        return redirect()->route('login');
    }
}
