<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMemberProfileIsComplete
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()->hasCompleteMemberProfile()) {
            return $next($request);
        }

        $program = $request->query('program', $request->input('program_id'));
        if ($request->routeIs('gpa.travel.register')) {
            $request->session()->forget('member.profile_program_id');
            $request->session()->put('member.profile_travel', true);
        } else {
            $request->session()->forget('member.profile_travel');
        }
        if ((is_string($program) || is_int($program)) && ctype_digit((string) $program)) {
            $request->session()->put('member.profile_program_id', (string) $program);
        }
        $message = 'Please add your address and phone number to your profile before applying for a programme.';
        if ($request->expectsJson()) {
            $errors = [];
            foreach (['telephone', 'address'] as $field) {
                if (blank($request->user()->{$field})) {
                    $errors[$field] = ['Please complete this field in your member profile.'];
                }
            }

            return response()->json(['message' => $message, 'errors' => $errors, 'profile_url' => route('gpa.account.profile')], 422);
        }

        return to_route('gpa.account.profile')->with('status', $message);
    }
}
