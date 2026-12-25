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
        $data = $request->validate(['email' => 'required|email|max:160', 'password' => 'required|string|max:200']);
        if ($wait = \App\Support\LoginGuard::lockedFor($data['email'])) {
            return back()->withErrors(['email' => __('extra.login_locked', ['minutes' => (int) ceil($wait / 60)])])->onlyInput('email');
        }
        if (! Auth::attempt($data, true)) {
            \App\Support\LoginGuard::failed($data['email']);

            return back()->withErrors(['email' => __('shop.login_failed')])->onlyInput('email');
        }
        \App\Support\LoginGuard::passed($data['email']);
        // Администратор и редактор влизат само през входа на панела - там се иска и кодът за двуфакторен вход.
        if ($request->user()->isStaff()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/'.trim((string) config('site.admin_path'), '/').'/login');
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
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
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
        $request->validate(['token' => 'required', 'email' => 'required|email', 'password' => ['required', 'confirmed', PasswordRule::defaults()]]);
        $status = Password::reset($request->only('email', 'password', 'password_confirmation', 'token'), function (User $user, string $password) {
            // Нова парола: старите "Запомни ме" на всички устройства спират да важат.
            $user->forceFill(['password' => $password, 'remember_token' => \Illuminate\Support\Str::random(60)])->save();
            \App\Support\LoginGuard::passed($user->email);
            event(new PasswordReset($user));
        });

        return $status === Password::PASSWORD_RESET
            ? redirect(lr('login'))->with('status', __('shop.reset_done'))
            : back()->withErrors(['email' => __('shop.reset_failed')]);
    }
}
