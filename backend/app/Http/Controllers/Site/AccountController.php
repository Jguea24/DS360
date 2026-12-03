<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/** Cuenta de los espectadores en la web. El panel tiene su propio acceso. */
class AccountController extends Controller
{
    public function loginForm(): View
    {
        return view('site.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        return redirect()->intended(route('public.catalog'));
    }

    public function registerForm(): View
    {
        return view('site.register');
    }

    public function register(RegisterRequest $request): RedirectResponse
    {
        Auth::guard('web')->login($request->createUser());
        $request->session()->regenerate();

        return redirect()->intended(route('public.catalog'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('public.catalog');
    }
}
