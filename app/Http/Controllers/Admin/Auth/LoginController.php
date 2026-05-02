<?php

namespace App\Http\Controllers\Admin\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LoginRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('admin.auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse|JsonResponse
    {
        $request->authenticate();
        $request->session()->regenerate();

        $request->session()->flash('success', 'Logged in successfully');

        $redirect = redirect()->intended(route('admin.dashboard'));

        if ($request->expectsJson()) {
            return response()->json([
                'redirect' => $redirect->getTargetUrl(),
                'message' => 'Logged in successfully',
            ]);
        }

        return $redirect;
    }

    public function destroy(Request $request): RedirectResponse|JsonResponse
    {
        Auth::guard('admin')->logout();
        // Do NOT invalidate the whole session — user(web) and admin sessions must stay independent.
        $request->session()->regenerateToken();

        $request->session()->flash('success', 'Logged out successfully');

        if ($request->expectsJson()) {
            return response()->json([
                'redirect' => route('admin.login'),
                'message' => 'Logged out successfully',
            ]);
        }

        return redirect()->route('admin.login');
    }
}
