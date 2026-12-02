<?php

namespace App\Http\Controllers;

use App\Services\GpaApi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class GpaPublicController extends Controller
{
    private const DEFAULT_PROGRAM = 'Drone Awareness & Basic Operation';

    public function __construct(private GpaApi $gpa) {}

    public function home(): View
    {
        return view('home', $this->gpa->homeFeeds());
    }

    public function programs(): View
    {
        $response = $this->gpa->get('Program/getAllPrograms');

        return view('gpa.programs', [
            'programs' => $this->gpa->rows($response),
            'unavailable' => ! $response?->successful() || ! is_array($this->gpa->body($response)['data'] ?? null),
        ]);
    }

    public function program(string $program): Response|View
    {
        $details = $this->programDetails($program);
        if ($details === null) {
            return response()->view('gpa.program', ['program' => null], 404);
        }

        return view('gpa.program', ['program' => $details, 'programId' => $program]);
    }

    public function registration(Request $request): View
    {
        return view('gpa.program-registration', $this->registrationProgram($request));
    }

    public function enroll(Request $request): RedirectResponse
    {
        $program = $this->registrationProgram($request);
        $details = $request->validate([
            'FirstName' => ['required', 'string', 'max:255'],
            'LastName' => ['required', 'string', 'max:255'],
            'Organization' => ['nullable', 'string', 'max:255'],
            'Email' => ['required', 'email', 'max:255'],
            'PhoneNumber' => ['required', 'string', 'max:60'],
        ]);

        $endpoint = config('gpa.program_registration_endpoint');
        if (blank($endpoint)) {
            return back()->withErrors(['registration' => 'Online program registration is currently unavailable.'])->withInput();
        }

        $response = $this->gpa->post($endpoint, $details + ['ProgramName' => $program['programName']], authenticated: true);
        $body = $this->gpa->body($response);
        if (! $response?->successful() || ($body['success'] ?? true) !== true) {
            return back()->withErrors(['registration' => $this->gpa->message($response, 'We could not confirm your program registration.')])->withInput();
        }

        return to_route('gpa.program-registration.create', array_filter(['program' => $program['programId']]))
            ->with('gpa.status', $this->gpa->message($response, 'Your program registration has been submitted.'));
    }

    /** @return array{programName: string, programId: string|null} */
    private function registrationProgram(Request $request): array
    {
        $program = $request->query('program');
        if ($program === null) {
            return ['programName' => self::DEFAULT_PROGRAM, 'programId' => null];
        }

        abort_unless(is_string($program) && ctype_digit($program), 404);
        $details = $this->programDetails($program);
        abort_if($details === null, 404);

        return ['programName' => $details['programname'], 'programId' => $program];
    }

    private function programDetails(string $program): ?array
    {
        $details = $this->gpa->data($this->gpa->get('Program/getProgram/'.$program));

        return is_array($details) && is_string($details['programname'] ?? null) ? $details : null;
    }
}
