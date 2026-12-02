<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Auth\GpaSession;
use App\Services\GpaApi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GpaAccountController extends Controller
{
    public function __construct(private GpaApi $gpa, private GpaSession $session) {}

    public function login(): RedirectResponse|View
    {
        return $this->session->current() ? to_route('gpa.account.dashboard') : view('gpa.login');
    }

    public function authenticate(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:4096'],
        ]);
        $response = $this->gpa->post('Auth/login', $credentials);
        $user = $this->gpa->data($response);

        if (! is_array($user) || empty($user['userid']) || ! is_string($user['jwt'] ?? null) || blank($user['jwt'])) {
            return back()->withErrors([
                'username' => $response === null
                    ? 'GPA sign-in is temporarily unavailable. Please try again.'
                    : $this->gpa->message($response, 'The email address or password is incorrect.'),
            ])->withInput($request->only('username'));
        }

        $name = trim(($user['firstname'] ?? '').' '.($user['lastname'] ?? '')) ?: 'User';
        $this->session->start((int) $user['userid'], $name, (string) ($user['role'] ?? ''), $user['jwt']);

        $intended = $request->session()->pull('gpa.intended');

        return $intended
            ? to_route($intended['name'], $intended['parameters'])
            : to_route('gpa.account.dashboard');
    }

    public function registration(): View
    {
        return view('gpa.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $details = $request->validate([
            'roleId' => ['required', 'integer', 'in:1,2'],
            'firstname' => ['required', 'string', 'max:255'],
            'lastname' => ['required', 'string', 'max:255'],
            'organization' => ['required_if:roleId,1', 'nullable', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'telephone' => ['nullable', 'string', 'max:60'],
            'address' => ['nullable', 'string', 'max:1000'],
            'password' => ['required', 'string', 'max:4096'],
        ]);
        $response = $this->gpa->post('Auth/register', [
            ...$details,
            'roleId' => (int) $details['roleId'],
            'organization' => (int) $details['roleId'] === 1 ? $details['organization'] : '',
            'telephone' => $details['telephone'] ?? '',
            'address' => $details['address'] ?? '',
        ]);
        $body = $this->gpa->body($response);

        if (! $response?->successful() || ($body['success'] ?? false) !== true) {
            return back()->withErrors(['email' => $this->gpa->message($response, 'Your GPA account could not be created.')])
                ->withInput($request->except('password'));
        }

        return to_route('home');
    }

    public function logout(Request $request): RedirectResponse
    {
        $this->session->forget();
        $request->session()->forget('gpa.intended');
        $request->session()->regenerate(true);

        return to_route('home');
    }

    public function dashboard(): RedirectResponse|View
    {
        $response = $this->gpa->get('Program/getAllPrograms', authenticated: true);
        if ($response?->unauthorized()) {
            $this->session->forget();

            return to_route('gpa.account.login');
        }

        $today = today()->format('Y-m-d');
        $programs = collect($this->gpa->rows($response))
            ->filter(fn (array $program): bool => is_string($program['programdate'] ?? null) && substr($program['programdate'], 0, 10) >= $today)
            ->sortBy('programdate')
            ->values();

        return view('gpa.dashboard', ['programs' => $programs]);
    }
}
