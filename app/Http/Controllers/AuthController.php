<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rules\Password as PasswordRule;

class AuthController extends Controller
{
    public function loginForm()
    {
        return view('theme::auth.login');
    }

    public function login(Request $request)
    {
        \App\Support\Bots::check($request);
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        if (! Auth::attempt($data, true)) {
            return back()->withErrors(['email' => __('shop.login_failed')])->onlyInput('email');
        }
        $request->session()->regenerate();

        return redirect()->intended(lr('account'));
    }

    public function registerForm()
    {
        return view('theme::auth.register');
    }

    public function register(Request $request)
    {
        \App\Support\Bots::check($request);
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:160|unique:users,email',
            'phone' => 'required|string|max:40',
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
            'newsletter' => 'nullable|boolean',
            'terms' => 'accepted',
            'website' => 'nullable|max:0',
        ]);
        $user = User::create([
            'name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'],
            'password' => $data['password'], 'locale' => app()->getLocale(), 'newsletter' => (bool) ($data['newsletter'] ?? false),
        ]);
        if ($user->newsletter) {
            NewsletterController::subscribe($user->email, 'register');
        }
        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->intended(lr('account'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect(lr('home'));
    }

    public function forgotForm()
    {
        return view('theme::auth.forgot');
    }

    public function forgot(Request $request)
    {
        \App\Support\Bots::check($request);
        $request->validate(['email' => 'required|email']);
        Password::sendResetLink($request->only('email'));

        // Един и същ отговор, независимо дали има такъв профил.
        return back()->with('status', __('shop.reset_sent'));
    }

    public function resetForm(Request $request, string $token)
    {
        return view('theme::auth.reset', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request)
    {
        $request->validate(['token' => 'required', 'email' => 'required|email', 'password' => ['required', 'confirmed', PasswordRule::min(8)]]);
        $status = Password::reset($request->only('email', 'password', 'password_confirmation', 'token'), function (User $user, string $password) {
            $user->forceFill(['password' => $password])->save();
            event(new PasswordReset($user));
        });

        return $status === Password::PASSWORD_RESET
            ? redirect(lr('login'))->with('status', __('shop.reset_done'))
            : back()->withErrors(['email' => __('shop.reset_failed')]);
    }
}
