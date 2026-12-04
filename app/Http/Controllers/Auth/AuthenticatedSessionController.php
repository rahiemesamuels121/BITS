<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Auth\SessionService;
use App\Services\Auth\UserLoginService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AuthenticatedSessionController extends Controller
{
    public function create(Request $request): View
    {
        if ($request->query('from') === 'loan') {
            $request->session()->put('url.intended', route('loans.apply'));
        }

        $loginPortal = $request->query('portal', $request->query('from') === 'loan' ? 'client' : 'gpa');

        return view('auth.login', ['loginPortal' => $loginPortal === 'client' ? 'client' : 'gpa']);
    }

    public function store(Request $request, UserLoginService $login): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:254'],
            'password' => ['required', 'string', 'max:4096'],
            'remember' => ['sometimes', 'boolean'],
        ]);

        $login->authenticate($credentials['email'], $credentials['password'], $request->boolean('remember'), $request->ip());
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'))->with('status', 'You are now signed in.');
    }

    public function destroy(Request $request, SessionService $sessions): RedirectResponse
    {
        $sessions->logout($request);

        return redirect()->route('home');
    }
}
