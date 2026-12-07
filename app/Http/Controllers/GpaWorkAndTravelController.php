<?php

namespace App\Http\Controllers;

use App\Models\CodeWorkAndTravelApplicationStatus;
use App\Models\User;
use App\Models\WorkTravelApplication;
use App\Services\GpaApplicationPdf;
use App\Services\WorkTravelApplicationService;
use DateTimeImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Throwable;

class GpaWorkAndTravelController extends Controller
{
    public function create(): View
    {
        return view('gpa.travel-registration', ['applicationForm' => config('gpa-application')]);
    }

    public function memberApplication(Request $request): View|RedirectResponse
    {
        abort_unless($this->registeredApplication(), 403, 'Please register for Work & Travel first.');
        if ($this->currentApplication()) {
            return to_route('gpa.travel.review');
        }

        return view('gpa.travel-registration', ['applicationForm' => config('gpa-application'), 'memberWorkspace' => true]);
    }

    public function register(Request $request): RedirectResponse
    {
        WorkTravelApplication::firstOrCreate([
            'user_id' => $request->user()->id, 'year' => config('gpa.application_year'),
        ], ['stages' => []]);

        return to_route('gpa.account.travel-application')->with('status', 'You are registered for Work & Travel. Complete your application below.');
    }

    public function start(): RedirectResponse
    {
        return to_route($this->currentApplication() ? 'gpa.travel.review' : ($this->registeredApplication() ? 'gpa.account.travel-application' : 'gpa.travel.information'));
    }

    public function progress(): View
    {
        return view('gpa.travel-progress', [
            'application' => $this->registeredApplication(),
            'workTravelStatuses' => CodeWorkAndTravelApplicationStatus::workflow(),
        ]);
    }

    public function store(Request $request, WorkTravelApplicationService $applications): JsonResponse|RedirectResponse
    {
        abort_unless($this->registeredApplication(), 403, 'Please register for Work & Travel first.');
        $form = config('gpa-application');
        $fields = $form['personal'] + $form['university'] + $form['programme'];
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
            'receipt' => ['required', 'file', 'mimetypes:image/jpeg,image/png,image/webp,application/pdf', 'extensions:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'FirstName' => ['required', 'string', 'max:255'],
            'LastName' => ['required', 'string', 'max:255'],
            'Email' => ['required', 'email', 'max:254'],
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
            'receipt.mimetypes' => 'Upload a JPG, PNG, WEBP image or PDF document.',
            'receipt.max' => 'Payment receipt must not exceed 5 MB.',
        ], array_map(fn (array $field): string => $field[0], $fields));
        if ($validator->fails()) {
            return $request->expectsJson()
                ? response()->json(['message' => $validator->errors()->first(), 'errors' => $validator->errors()], 422)
                : to_route('gpa.travel.create')->withErrors($validator);
        }

        $valid = $validator->validated();
        $application = array_replace(array_fill_keys(array_keys($fields), null), array_intersect_key($valid, $fields));
        $application['AllAcknowledgementsApproved'] = true;
        $application['ApplicantSignature'] = $valid['applicant_signature'];
        $application['SignatureDate'] = $valid['signature_date'];
        $application['Initials'] = $valid['initials'];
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

        $path = null;
        try {
            $saved = DB::transaction(function () use ($request, $application, $payment, $valid, $applications, &$path): bool {
                User::query()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
                if ($this->currentApplication()) {
                    return false;
                }
                $path = $valid['receipt']->store('work-travel/'.$request->user()->id, 'local');
                if ($path === false) {
                    throw new \RuntimeException('The receipt could not be stored.');
                }
                $applications->create(
                    $request->user()->id, (int) config('gpa.application_year'),
                    array_change_key_case($application, CASE_LOWER), $payment, $path, $valid['receipt'],
                );

                return true;
            });
            if (! $saved) {
                return $this->submissionResponse($request, 'You already have an application for this season.', 409);
            }
        } catch (UniqueConstraintViolationException) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }

            return $this->submissionResponse($request, 'You already have an application for this season.', 409);
        } catch (Throwable $exception) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }

        return $this->submissionResponse($request, 'Application submitted successfully.', 200);
    }

    public function review(): View
    {
        $record = $this->currentApplication();
        abort_unless($record, 404);

        return view('gpa.travel-review', $this->reviewData($record->applicationData()));
    }

    public function download(GpaApplicationPdf $pdf): Response
    {
        $record = $this->currentApplication();
        abort_unless($record, 404);
        $review = $this->reviewData($record->applicationData());

        return response($pdf->render($review['name'], $review['sections']), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="Work-and-Travel-Application.pdf"',
        ]);
    }

    private function registeredApplication(): ?WorkTravelApplication
    {
        return WorkTravelApplication::query()->where('user_id', Auth::id())->where('year', config('gpa.application_year'))->first();
    }

    private function currentApplication(): ?WorkTravelApplication
    {
        return WorkTravelApplication::query()->where('user_id', Auth::id())->where('year', config('gpa.application_year'))->whereNotNull('submitted_at')->first();
    }

    private function submissionResponse(Request $request, string $message, int $status): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], $status);
        }

        return $status === 200
            ? to_route('gpa.travel.progress')->with('gpa.submitted', $message)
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
