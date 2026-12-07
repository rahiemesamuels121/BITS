<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Program;
use App\Models\ProgramRegistration;
use App\Models\Service;
use App\Models\Testimonial;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class GpaPublicController extends Controller
{
    public function home(): View
    {
        return view('home', [
            'articles' => Article::query()->whereNotNull('published_at')->where('published_at', '<=', now())
                ->orderByDesc('published_at')->orderByDesc('id')->limit(12)->get()->map(fn (Article $article): array => [
                    'title' => $article->title, 'shortdescription' => $article->short_description,
                    'imageurl' => $article->imageUrl(), 'imagealt' => $article->image_alt ?: $article->title,
                    'hyperlink' => $article->hyperlink, 'createddate' => $article->published_at->toDateString(),
                ])->all(),
            'testimonials' => Testimonial::query()->where('is_published', true)->latest('id')->limit(12)->get()
                ->map(fn (Testimonial $testimonial): array => ['username' => $testimonial->username,
                    'testimonialtitle' => $testimonial->title, 'testimonialbody' => $testimonial->body])->all(),
        ]);
    }

    public function programs(Request $request): View
    {
        $filters = $request->validate([
            'type' => ['nullable', 'integer', 'exists:code_program_type,id'],
            'q' => ['nullable', 'string', 'max:200'],
        ]);
        $search = trim((string) ($filters['q'] ?? ''));

        return view('gpa.programs', [
            'programTypes' => DB::table('code_program_type')->orderBy('name')->get(['id', 'name']),
            'selectedType' => $filters['type'] ?? null,
            'search' => $search,
            'hasFilters' => filled($filters['type'] ?? null) || $search !== '',
            'programs' => DB::table('programs')
                ->join('code_program_type', 'programs.code_program_type_id', '=', 'code_program_type.id')
                ->when($filters['type'] ?? null, fn ($query, $type) => $query->where('programs.code_program_type_id', $type))
                ->when($search !== '', function ($query) use ($search): void {
                    $query->where(function ($query) use ($search): void {
                        $query->where('programs.name', 'like', '%'.$search.'%')
                            ->orWhere('programs.description', 'like', '%'.$search.'%');
                    });
                })
                ->orderBy('programs.name')
                ->orderBy('programs.id')
                ->get(['programs.id', 'programs.name', 'programs.description', 'code_program_type.name as category_name']),
        ]);
    }

    public function services(): View
    {
        return view('gpa.services', [
            'services' => DB::table('services')
                ->join('code_service_type', 'services.code_service_type_id', '=', 'code_service_type.id')
                ->orderBy('services.name')
                ->orderBy('services.id')
                ->get(['services.id', 'services.name', 'services.description', 'code_service_type.name as category_name']),
        ]);
    }

    public function service(Service $service): View
    {
        return view('gpa.service', ['service' => $service]);
    }

    public function program(Request $request, string $program): Response|View
    {
        $details = $this->programDetails($program);
        if ($details === null) {
            return response()->view('gpa.program', ['program' => null], 404);
        }

        return view('gpa.program', [
            'program' => $details, 'programId' => $program,
            'registration' => $request->user()?->isMember()
                ? ProgramRegistration::query()->where('user_id', $request->user()->id)->where('program_id', $program)->first()
                : null,
        ]);
    }

    public function registration(Request $request): View
    {
        $program = $this->registrationProgram($request);

        return view('gpa.program-registration', $program + [
            'registration' => ProgramRegistration::query()->where('user_id', $request->user()->id)->where('program_id', $program['programId'])->first(),
        ]);
    }

    public function enroll(Request $request): RedirectResponse
    {
        $selection = $request->validate(['program_id' => ['required', 'integer', 'exists:programs,id']]);
        $record = Program::query()->findOrFail($selection['program_id']);
        $queryId = $request->query('program');
        if ($queryId !== null && (! is_string($queryId) || $queryId !== (string) $record->id)) {
            throw ValidationException::withMessages(['program_id' => 'The selected programme does not match this application.']);
        }
        $details = $request->validate([
            'FirstName' => ['required', 'string', 'max:255'],
            'LastName' => ['required', 'string', 'max:255'],
            'Organization' => ['nullable', 'string', 'max:255'],
            'Email' => ['required', 'email', 'max:255'],
            'PhoneNumber' => ['required', 'string', 'max:60'],
        ]);

        $registration = ProgramRegistration::firstOrCreate([
            'user_id' => $request->user()->id,
            'program_id' => $record->id,
        ], ['details' => $details]);

        return to_route('gpa.program-registration.create', ['program' => $record->id])
            ->with('gpa.status', $registration->wasRecentlyCreated
                ? 'Your programme registration has been saved.'
                : 'You have already applied for this programme. Each member can apply only once.');
    }

    /** @return array{programName: string, programId: string|null, programDate: string|null, programDuration: string} */
    private function registrationProgram(Request $request): array
    {
        $program = $request->query('program');
        if ($program === null) {
            return ['programName' => 'Choose a programme', 'programId' => null, 'programDate' => null, 'programDuration' => 'To be confirmed'];
        }

        abort_unless(is_string($program) && ctype_digit($program), 404);
        $details = $this->programDetails($program);
        abort_if($details === null, 404);

        return ['programName' => $details['programname'], 'programId' => $program, 'programDate' => $details['programdate'], 'programDuration' => $details['durationlabel']];
    }

    private function programDetails(string $program): ?array
    {
        $record = Program::query()->find($program);

        return $record ? [
            'programid' => $record->id, 'programname' => $record->name,
            'programdescription' => $record->description, 'programdate' => $record->starts_at?->toIso8601String(),
            'durationlabel' => $record->durationLabel(),
        ] : null;
    }
}
