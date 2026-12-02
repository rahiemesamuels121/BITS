<?php

namespace App\Http\Controllers;

use App\Services\Auth\GpaSession;
use App\Services\GpaApi;
use App\Services\GpaApplicationPdf;
use DateTimeImmutable;
use Illuminate\Http\Client\Response as ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class GpaWorkAndTravelController extends Controller
{
    public function __construct(private GpaApi $gpa, private GpaSession $session) {}

    public function create(): View
    {
        return view('gpa.travel-registration', ['applicationForm' => config('gpa-application')]);
    }

    public function start(): RedirectResponse
    {
        $response = $this->applicationRequest('hasExistingApplication');
        if ($response?->unauthorized()) {
            return $this->loginAgain();
        }

        return match ($this->gpa->data($response)) {
            true => to_route('gpa.travel.review'),
            false => to_route('gpa.travel.create'),
            default => to_route('gpa.travel.progress'),
        };
    }

    public function progress(): View|RedirectResponse
    {
        $response = $this->applicationRequest('getExistingApplication');
        if ($response?->unauthorized()) {
            return $this->loginAgain();
        }

        $application = $this->gpa->data($response);
        $applicationId = $application['id'] ?? $application['applicationid'] ?? null;
        $progress = [];
        $error = null;
        if ($applicationId && ctype_digit((string) $applicationId)) {
            $response = $this->gpa->get('WorkAndTravel/applications/'.$applicationId.'/progress', authenticated: true);
            if ($response?->unauthorized()) {
                return $this->loginAgain();
            }
            $progress = $this->gpa->data($response);
            if ($progress === null) {
                $error = $this->gpa->message($response, 'Your application progress could not be loaded.');
            }
        } elseif (! $response?->successful() && ! $response?->notFound()) {
            $error = $this->gpa->message($response, 'Your application progress could not be loaded.');
        }

        $rows = ($progress['success'] ?? true) === true ? ($progress['data'] ?? $progress) : [];
        $stages = collect(is_array($rows) && array_is_list($rows) ? array_filter($rows, 'is_array') : [])
            ->sortBy('displayorder')
            ->map(function (array $stage): array {
                $stage['statuscode'] = strtoupper($stage['statuscode'] ?? '');
                $stage['stagecode'] = strtoupper($stage['stagecode'] ?? '');

                return $stage;
            })
            ->values();
        $completed = $stages->where('statuscode', 'COMPLETED')->count();
        $active = $stages->firstWhere('statuscode', 'IN_PROGRESS');

        return view('gpa.travel-progress', [
            'stages' => $stages,
            'completed' => $completed,
            'percentage' => $stages->isEmpty() ? 0 : (int) round(100 * $completed / $stages->count()),
            'currentStage' => $active ?? $stages->first(fn (array $stage): bool => $stage['statuscode'] !== 'COMPLETED'),
            'overallStatus' => $stages->isNotEmpty() && $completed === $stages->count() ? 'Completed' : ($active ? 'In Progress' : 'Not Started'),
            'error' => $error,
        ]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $form = config('gpa-application');
        $fields = $form['personal'] + $form['university'] + $form['programme'] + $form['office'];
        foreach ([1, 2] as $contact) {
            foreach ($form['emergency'] as $key => $definition) {
                $fields['Emergency'.$contact.$key] = $definition;
            }
        }

        $rules = [];
        foreach ($fields as $key => $field) {
            $rules[$key] = match ($field[1] ?? 'text') {
                'date' => ['nullable', 'date_format:Y-m-d'],
                'email' => ['nullable', 'email', 'max:255'],
                'textarea' => ['nullable', 'string', 'max:10000'],
                default => ['nullable', 'string', 'max:255'],
            };
        }

        $rules = array_replace($rules, [
            'Gender' => ['nullable', 'in:F,M'],
            'AcademicYear' => ['nullable', 'integer', 'between:1,4'],
            'ReturnDate' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:DepartureDate'],
            'PreviousJ1' => ['nullable', 'boolean'],
            'PreviousJ1Count' => ['nullable', 'integer', 'min:0', 'max:2147483647'],
            'VisaRefused' => ['nullable', 'boolean'],
            'initials' => ['required', 'array', 'size:7'],
            'applicant_signature' => ['required', 'string', 'max:255'],
            'signature_date' => ['required', 'date_format:Y-m-d'],
            'AmountPaid' => ['required', 'numeric', 'decimal:0,2', 'between:0.01,999999999.99'],
            'CurrencyCode' => ['required', 'in:USD,JMD'],
            'PaymentReference' => ['required', 'string', 'max:100'],
            'SubmittedAt' => ['nullable', 'date_format:Y-m-d'],
            'Notes' => ['nullable', 'string', 'max:1000'],
            'receipt' => ['required', 'file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:5120'],
        ]);
        if (blank($request->input('DepartureDate'))) {
            $rules['ReturnDate'] = ['nullable', 'date_format:Y-m-d'];
        }
        foreach (array_keys($form['acknowledgements']) as $index) {
            $rules['initials.'.$index] = ['required', 'string', 'max:12'];
        }

        $validator = Validator::make($request->all(), $rules, [
            'ReturnDate.after_or_equal' => 'Return date must be on or after the departure date.',
            'initials.*.required' => 'Please initial all seven acknowledgements.',
            'receipt.mimetypes' => 'Upload a JPG, PNG or WEBP image.',
            'receipt.max' => 'Payment receipt must not exceed 5 MB.',
        ], array_map(fn (array $field): string => $field[0], $fields));
        if ($validator->fails()) {
            return $request->expectsJson()
                ? response()->json(['message' => $validator->errors()->first(), 'errors' => $validator->errors()], 422)
                : to_route('gpa.travel.create')->withErrors($validator);
        }

        $valid = $validator->validated();
        $application = array_replace(array_fill_keys(array_keys($fields), null), array_intersect_key($valid, $fields));
        $application['Id'] = 0;
        $application['AllAcknowledgementsApproved'] = true;
        foreach (['AcademicYear', 'PreviousJ1Count'] as $integer) {
            $application[$integer] = $application[$integer] === null ? null : (int) $application[$integer];
        }
        foreach (['PreviousJ1', 'VisaRefused'] as $boolean) {
            $application[$boolean] = $application[$boolean] === null ? null : (bool) $application[$boolean];
        }
        $payment = [
            'AmountPaid' => (float) $valid['AmountPaid'],
            'CurrencyCode' => $valid['CurrencyCode'],
            'PaymentReference' => $valid['PaymentReference'],
            'SubmittedAt' => isset($valid['SubmittedAt']) ? $valid['SubmittedAt'].'T00:00:00' : null,
            'Notes' => $valid['Notes'] ?? null,
        ];

        $account = $this->session->current();
        $lock = Cache::lock('gpa:application:'.config('gpa.application_year').':'.$account['id'], 35);
        if (! $lock->get()) {
            return $this->submissionResponse($request, 'An application is already being submitted. Please wait.', 409);
        }

        try {
            $existing = $this->applicationRequest('hasExistingApplication');
            if ($existing?->unauthorized()) {
                $this->session->forget();

                return $this->submissionResponse($request, 'Please log in again before submitting.', 401);
            }
            $hasApplication = $this->gpa->data($existing);
            if ($hasApplication === true) {
                return $this->submissionResponse($request, 'You already have an application for this season.', 409);
            }
            if ($hasApplication !== false) {
                return $this->submissionResponse($request, 'Your application status could not be checked. Please try again.', 503);
            }

            $response = $this->gpa->submitApplication($application, $payment, $valid['receipt']);
        } finally {
            $lock->release();
        }

        if ($response === null) {
            return $this->submissionResponse($request, 'Submission could not be confirmed. Check with the agency before retrying.', 503);
        }
        if ($response->unauthorized()) {
            $this->session->forget();

            return $this->submissionResponse($request, 'Please log in again before submitting.', 401);
        }

        $body = $this->gpa->body($response);
        $accepted = $response->successful() && ($response->body() === '' || ($body !== [] && ($body['success'] ?? true) === true));

        return $this->submissionResponse(
            $request,
            $this->gpa->message($response, $accepted ? 'Application submitted successfully.' : 'The application could not be submitted.'),
            $accepted ? 200 : 422,
        );
    }

    public function review(): View|RedirectResponse
    {
        $response = $this->applicationRequest('getExistingApplication');
        if ($response?->unauthorized()) {
            return $this->loginAgain();
        }
        $application = $this->gpa->data($response);

        return view('gpa.travel-review', $this->reviewData(is_array($application) ? $application : []));
    }

    public function download(GpaApplicationPdf $pdf): Response|RedirectResponse
    {
        $response = $this->applicationRequest('getExistingApplication');
        if ($response?->unauthorized()) {
            return $this->loginAgain();
        }
        $application = $this->gpa->data($response);
        abort_unless(is_array($application) && $application !== [], 404);
        $review = $this->reviewData($application);
        $content = $pdf->render($review['name'], $review['sections']);

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="Work-and-Travel-Application.pdf"',
        ]);
    }

    private function applicationRequest(string $action): ?ApiResponse
    {
        return $this->gpa->get('WorkAndTravel/applications/'.$action, ['year' => config('gpa.application_year')], authenticated: true);
    }

    private function loginAgain(): RedirectResponse
    {
        $this->session->forget();

        return to_route('gpa.account.login');
    }

    private function submissionResponse(Request $request, string $message, int $status): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], $status);
        }

        return $status === 200
            ? to_route('gpa.travel.create')->with('gpa.submitted', $message)
            : to_route('gpa.travel.create')->withErrors(['application' => $message]);
    }

    /** @return array{application: array, name: string, sections: array, approved: bool} */
    private function reviewData(array $application): array
    {
        $sections = [];
        foreach (config('gpa-application.review') as $section => [$subtitle, $fields]) {
            $values = [];
            foreach ($fields as $key => $label) {
                $values[$label] = $this->formatValue($key, $application[strtolower($key)] ?? null);
            }
            $sections[$section] = [$subtitle, $values];
        }
        $approved = ($application['allacknowledgementsapproved'] ?? false) === true;
        $sections['Participation Summary'] = ['Additional information provided by the applicant', [
            'Response' => $application['participationsummary'] ?? 'Not provided',
        ]];
        $sections['Acknowledgements'] = ['Application declarations and approvals', [
            $approved ? 'Acknowledgements Approved' : 'Acknowledgements Not Completed' => $approved
                ? 'All required acknowledgements have been signed or approved.'
                : 'One or more required acknowledgements have not yet been approved.',
        ]];
        $sections['Application Processing'] = ['Office processing information', [
            'Received By' => $application['receivedby'] ?? '',
            'Received Date' => $this->formatValue('ReceivedDate', $application['receiveddate'] ?? null),
        ]];

        return [
            'application' => $application,
            'name' => trim(implode(' ', array_filter([$application['firstname'] ?? '', $application['middlename'] ?? '', $application['lastname'] ?? '']))) ?: 'Applicant',
            'sections' => $sections,
            'approved' => $approved,
        ];
    }

    private function formatValue(string $field, mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        if (str_ends_with($field, 'Date') || $field === 'DateOfBirth') {
            $date = date_create_immutable($value);

            return $date instanceof DateTimeImmutable ? $date->format('d M Y') : '';
        }

        return match ($field) {
            'Gender' => ['F' => 'Female', 'M' => 'Male'][$value] ?? (string) $value,
            'PreviousJ1', 'VisaRefused' => $value ? 'Yes' : 'No',
            'AcademicYear' => 'Year '.$value,
            default => (string) $value,
        };
    }
}
