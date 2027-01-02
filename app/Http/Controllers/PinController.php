<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class PinController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    public function show(Request $request): View|RedirectResponse
    {
        // Fail closed: reaching the PIN screen always locks the session.
        $request->session()->forget('pin_last_activity');

        return $request->user()->pin_hash ? view('pin.show') : redirect()->route($request->user()->homeRoute());
    }

    public function unlock(Request $request): RedirectResponse
    {
        $user = $request->user();
        $request->validate(['pin' => ['required', 'digits:4']]);

        if ($user->pin_hash && Hash::check($request->input('pin'), $user->pin_hash)) {
            $request->session()->forget('pin_attempts');
            $request->session()->regenerate();
            $request->session()->put('pin_last_activity', now()->timestamp);

            return redirect()->intended(route($user->homeRoute()));
        }

        $request->session()->forget('pin_last_activity');

        // Counted per session: a fresh session needs a password login.
        $request->session()->increment('pin_attempts');

        $left = self::MAX_ATTEMPTS - $request->session()->get('pin_attempts');

        if ($left <= 0) {
            return $this->logout($request, 'Too many attempts. Log in with your password.');
        }

        return redirect()->route('pin.show')->withErrors(['pin' => trans_choice('Wrong PIN. :n try left.|Wrong PIN. :n tries left.', $left, ['n' => $left])]);
    }

    public function lock(Request $request): RedirectResponse
    {
        $request->session()->forget('pin_last_activity');

        return redirect()->route('pin.show');
    }

    public function forgot(Request $request): RedirectResponse
    {
        return $this->logout($request, 'Log in with your password, then reset your PIN in Settings.');
    }

    private function logout(Request $request, string $message): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', $message);
    }
}
