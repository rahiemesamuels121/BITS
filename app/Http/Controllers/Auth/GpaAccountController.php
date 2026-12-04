<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Program;
use App\Models\Role;
use App\Models\User;
use App\Services\Auth\GpaSession;
use App\Services\Auth\SessionService;
use App\Services\Auth\UserLoginService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class GpaAccountController extends Controller
{
    public function __construct(private GpaSession $session) {}

    public function login(): RedirectResponse|View
    {
        return $this->session->current() ? to_route('gpa.account.dashboard') : to_route('login', ['portal' => 'gpa']);
    }

    public function authenticate(Request $request, UserLoginService $login): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:4096'],
        ]);
        $login->authenticate($credentials['username'], $credentials['password'], false, $request->ip());
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'))->with('status', 'You are now signed in.');
    }

    public function registration(): View
    {
        return view('gpa.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        $details = $request->validate([
            'roleId' => ['required', 'integer', 'in:1,2'],
            'firstname' => ['required', 'string', 'max:255'],
            'lastname' => ['required', 'string', 'max:255'],
            'organization' => ['required_if:roleId,1', 'nullable', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:254', 'unique:users,email'],
            'telephone' => ['nullable', 'string', 'max:60'],
            'address' => ['nullable', 'string', 'max:1000'],
            'password' => ['required', 'string', 'max:72', Password::min(12)],
        ]);
        DB::transaction(function () use ($details): void {
            $user = new User;
            $user->forceFill([
                'name' => trim($details['firstname'].' '.$details['lastname']),
                'first_name' => $details['firstname'], 'last_name' => $details['lastname'],
                'email' => $details['email'], 'password' => $details['password'],
                'account_type' => (int) $details['roleId'] === 1 ? 'organization' : 'individual',
                'organization' => (int) $details['roleId'] === 1 ? $details['organization'] : null,
                'telephone' => $details['telephone'] ?? null, 'address' => $details['address'] ?? null,
                'is_active' => true,
            ]);
            $user->role()->associate(Role::member());
            $user->save();
        });

        return to_route('login')->with('status', 'Your account has been created. Please sign in.');
    }

    public function logout(Request $request, SessionService $sessions): RedirectResponse
    {
        $sessions->logout($request);

        return to_route('home');
    }

    public function dashboard(): RedirectResponse|View
    {
        return $this->programPage('gpa.dashboard');
    }

    public function programs(): RedirectResponse|View
    {
        return $this->programPage('gpa.member-programs');
    }

    private function programPage(string $view): View
    {
        $registered = Program::query()->whereHas('registrations', fn ($query) => $query->where('user_id', Auth::id()))
            ->orderBy('starts_at')->orderBy('id')->get();
        $toRow = fn (Program $program): array => [
            'programid' => $program->id, 'programname' => $program->name,
            'programdate' => $program->starts_at?->toIso8601String(),
        ];

        return view($view, [
            'programs' => $registered->filter(fn (Program $program): bool => $program->starts_at !== null && $program->starts_at->gte(today()))->map($toRow)->values(),
            'previousPrograms' => $registered->filter(fn (Program $program): bool => $program->starts_at !== null && $program->starts_at->lt(today()))->sortByDesc('starts_at')->map($toRow)->values(),
            'undatedPrograms' => $registered->whereNull('starts_at')->map($toRow)->values(),
            'programsUnavailable' => false,
            'hasSchedule' => true,
            'catalogPrograms' => DB::table('programs')
                ->join('code_program_type', 'programs.code_program_type_id', '=', 'code_program_type.id')
                ->orderBy('programs.name')->orderBy('programs.id')
                ->get(['programs.id', 'programs.name', 'programs.description', 'code_program_type.name as category_name']),
        ]);
    }
}
