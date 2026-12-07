<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class ApplicantRegistrationController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        if ($request->user()) {
            return to_route('loans.apply');
        }
        $request->session()->put('url.intended', route('loans.apply'));

        return view('auth.applicant-signup');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:254', 'unique:users,email'],
            'password' => ['required', 'string', 'confirmed', Password::min(12), 'max:72', 'regex:/\A[^\x00]{1,72}\z/'],
        ], [
            'password.regex' => 'Use a password of up to 72 bytes without null characters.',
        ]);
        $user = new User([
            'name' => $data['name'],
            'email' => Str::lower($data['email']),
            'password' => $data['password'],
        ]);
        $user->role()->associate(Role::signupMember());
        try {
            $user->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'An account already uses this email. Sign in to continue.']);
        }
        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->forget('url.intended');

        return to_route('loans.apply');
    }
}
