<?php

namespace App\Models;

use Database\Factories\WorkTravelApplicationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection;
use LogicException;

#[Fillable(['user_id', 'year', 'application', 'payment', 'receipt_path', 'stages', 'submitted_at', 'registration_details'])]
#[Hidden(['documents', 'paymentDocument', 'registration_details', 'application', 'payment', 'receipt_path', 'personalDetails', 'universityDetails', 'emergencyContacts', 'programmeDetails', 'acknowledgements', 'paymentDetails', 'review'])]
class WorkTravelApplication extends Model
{
    /** @use HasFactory<WorkTravelApplicationFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::saving(function (self $application): void {
            if (! $application->exists || $application->isDirty(['year', 'work_and_travel_program_id'])) {
                $program = WorkAndTravelProgram::forYear((int) $application->year);
                if ($application->work_and_travel_program_id !== null && (int) $application->work_and_travel_program_id !== $program->id) {
                    throw new LogicException('The Work & Travel intake must match the application year.');
                }
                $application->workAndTravelProgram()->associate($program);
            }
            if (! $application->exists || $application->isDirty('submitted_at')) {
                $application->status()->associate(CodeWorkAndTravelApplicationStatus::forSubmission($application->isSubmitted()));
            }
        });
    }

    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by_id')->withTrashed();
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(CodeWorkAndTravelApplicationStatus::class, 'code_work_and_travel_application_status_id');
    }

    public function workAndTravelProgram(): BelongsTo
    {
        return $this->belongsTo(WorkAndTravelProgram::class, 'work_and_travel_program_id');
    }

    public const array APPLICATION_STEPS = [
        'personalDetails' => WorkTravelPersonalDetail::class,
        'universityDetails' => WorkTravelUniversityDetail::class,
        'programmeDetails' => WorkTravelProgrammeDetail::class,
        'acknowledgements' => WorkTravelAcknowledgement::class,
    ];

    /**
     * @param  Collection<int, CodeWorkAndTravelApplicationStatus>  $statuses
     * @return array{steps: array<int, array{status: CodeWorkAndTravelApplicationStatus, state: string}>, current: CodeWorkAndTravelApplicationStatus|null, next: CodeWorkAndTravelApplicationStatus|null, completed: int, total: int, percentage: int}
     */
    public function statusJourney(Collection $statuses): array
    {
        $this->loadMissing('status');
        $statuses = $statuses->values();
        $position = $this->isSubmitted() ? $statuses->search(fn ($status) => $status->id === $this->code_work_and_travel_application_status_id) : false;
        if ($position === false && $this->isSubmitted() && $this->status->code === CodeWorkAndTravelApplicationStatus::SUBMITTED) {
            $position = $statuses->search(fn ($status) => $status->code === CodeWorkAndTravelApplicationStatus::PENDING_REVIEW);
        }
        $steps = [];
        foreach ($statuses as $index => $status) {
            $steps[] = ['status' => $status, 'state' => $position !== false && $index < $position ? 'complete' : ($position === $index ? 'current' : 'upcoming')];
        }
        $completed = $position === false ? 0 : $position;

        return [
            'steps' => $steps, 'current' => $position === false ? null : $statuses->get($position),
            'next' => $position === false ? ($this->isSubmitted() ? null : $statuses->first()) : $statuses->get($position + 1),
            'completed' => $completed, 'total' => $statuses->count(),
            'percentage' => $statuses->isEmpty() ? 0 : (int) round(100 * $completed / $statuses->count()),
        ];
    }

    public function isSubmitted(): bool
    {
        return $this->submitted_at !== null;
    }

    public function personalDetails(): HasOne
    {
        return $this->hasOne(WorkTravelPersonalDetail::class, 'application_id');
    }

    public function universityDetails(): HasOne
    {
        return $this->hasOne(WorkTravelUniversityDetail::class, 'application_id');
    }

    public function emergencyContacts(): HasMany
    {
        return $this->hasMany(WorkTravelEmergencyContact::class, 'application_id')->orderBy('contact_number');
    }

    public function programmeDetails(): HasOne
    {
        return $this->hasOne(WorkTravelProgrammeDetail::class, 'application_id');
    }

    public function acknowledgements(): HasOne
    {
        return $this->hasOne(WorkTravelAcknowledgement::class, 'application_id');
    }

    public function paymentDocument(): HasOne
    {
        return $this->hasOne(PaymentDocument::class, 'application_id');
    }

    public function paymentDetails(): HasOne
    {
        return $this->hasOne(WorkTravelPayment::class, 'application_id');
    }

    public function review(): HasOne
    {
        return $this->hasOne(WorkTravelReview::class, 'application_id');
    }

    /** @return array<string, mixed> */
    public function applicationData(): array
    {
        $this->loadMissing([...array_keys(self::APPLICATION_STEPS), 'emergencyContacts', 'review']);
        if (! $this->review) {
            return $this->application ?? [];
        }
        $data = $this->review->additional_data ?? [];
        foreach (self::APPLICATION_STEPS as $relation => $model) {
            foreach ($model::FIELD_MAP as $key => $column) {
                $data[$key] = $this->{$relation}?->{$column};
            }
        }
        foreach ($this->emergencyContacts as $contact) {
            foreach (WorkTravelEmergencyContact::FIELD_MAP as $key => $column) {
                $data['emergency'.$contact->contact_number.$key] = $contact->{$column};
            }
        }

        return $data;
    }

    /** @return array<string, mixed> */
    public function paymentData(): array
    {
        $this->loadMissing(['paymentDetails', 'paymentDocument', 'review']);
        if (! $this->paymentDetails && ! $this->paymentDocument) {
            return $this->payment ?? [];
        }
        $data = $this->review?->additional_payment_data ?? [];
        foreach (WorkTravelPayment::FIELD_MAP as $key => $column) {
            $data[$key] = in_array($key, ['AmountPaid', 'CurrencyCode', 'PaymentReference'], true) && $this->paymentDocument
                ? $this->paymentDocument->{$column} : $this->paymentDetails?->{$column};
        }

        return $data;
    }

    public function documents(): HasMany
    {
        return $this->hasMany(WorkTravelDocument::class, 'application_id');
    }

    public function receiptPath(): ?string
    {
        $this->loadMissing(['paymentDetails', 'paymentDocument']);

        return $this->paymentDocument?->file_path ?? $this->paymentDetails?->receipt_path ?? $this->receipt_path;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected function casts(): array
    {
        return ['application' => 'encrypted:array', 'payment' => 'encrypted:array', 'stages' => 'array', 'year' => 'integer', 'submitted_at' => 'datetime', 'confirmed_at' => 'datetime', 'registration_details' => 'encrypted:array'];
    }

    /** @return list<array<string, mixed>> */
    public static function initialStages(): array
    {
        $stages = [];
        foreach (array_keys(config('gpa-application.stage_descriptions')) as $index => $code) {
            $stages[] = [
                'stagecode' => $code,
                'stagename' => ucwords(strtolower(str_replace('_', ' ', $code))),
                'displayorder' => $index + 1,
                'statuscode' => $index === 0 ? 'COMPLETED' : 'NOT_STARTED',
                'statusname' => $index === 0 ? 'Completed' : 'Not started',
                'completedat' => $index === 0 ? now()->toIso8601String() : null,
                'startedat' => $index === 0 ? now()->toIso8601String() : null,
                'notes' => $index === 0 ? 'Application received. Payment proof is awaiting staff verification.' : null,
            ];
        }

        return $stages;
    }
}
