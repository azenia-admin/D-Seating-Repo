<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ImpersonationController extends Controller
{
    public function leave(Request $request): RedirectResponse
    {
        if (! $request->session()->has('impersonating_admin_id')) {
            return redirect()->route('admin.dashboard');
        }

        // End web-guard impersonation and keep admin session intact.
        Auth::guard('web')->logout();
        $request->session()->forget(['impersonating_admin_id', 'impersonating_user_id']);

        return redirect()->route('admin.dashboard');
    }
}

