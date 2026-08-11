<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\TwoFactor\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Second step of the login flow for accounts with two-factor authentication
 * enabled.
 *
 * AuthenticatedSessionController does not log the user in yet — it stashes
 * the pending user id in the session and sends them here. This controller
 * verifies the TOTP code (or a single-use recovery code), then completes the
 * login. The pending flag lives only in the session, so it cannot be forged
 * without first passing the password check.
 */
class TwoFactorChallengeController extends Controller
{
    public function __construct(private readonly TwoFactorService $twoFactor) {}

    /**
     * Show the challenge form.
     */
    public function create(Request $request): Response|RedirectResponse
    {
        if (! $request->session()->has('login.two_factor_user_id')) {
            return redirect()->route('login');
        }

        return Inertia::render('Auth/TwoFactorChallenge');
    }

    /**
     * Verify the submitted code and complete the login.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = User::find($request->session()->get('login.two_factor_user_id'));

        if (! $user) {
            return redirect()->route('login');
        }

        // The account was disabled (or otherwise changed) while the challenge
        // was pending — the requirement no longer applies, finish the login.
        if (! $user->twoFactorEnabled()) {
            return $this->completeLogin($request, $user);
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20'],
        ]);

        $code = $validated['code'];

        $valid = $request->boolean('recovery')
            ? $this->twoFactor->consumeRecoveryCode($user, $code)
            : $this->twoFactor->verify($user, $code);

        if (! $valid) {
            return Redirect::back()->withErrors([
                'code' => 'The code you entered is invalid. Please try again.',
            ]);
        }

        return $this->completeLogin($request, $user);
    }

    /**
     * Log the user in, refresh the session and clear the pending flag.
     */
    private function completeLogin(Request $request, User $user): RedirectResponse
    {
        Auth::login($user, (bool) $request->session()->pull('login.two_factor_remember'));

        $request->session()->forget('login.two_factor_user_id');
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }
}
