<?php

namespace App\Models;

use Database\Factories\CodeWorkAndTravelApplicationStatusFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'sort_order', 'description'])]
class CodeWorkAndTravelApplicationStatus extends Model
{
    /** @use HasFactory<CodeWorkAndTravelApplicationStatusFactory> */
    use HasFactory;

    public const string REGISTERED = 'registered';

    public const string SUBMITTED = 'submitted';

    public const string PENDING_REVIEW = 'pending_review';

    public const string AWAITING_REGISTRATION_DOCUMENT = 'awaiting_registration_document';

    public const string AWAITING_PROGRAM_FEE_PAYMENT = 'awaiting_program_fee_payment';

    public const string INTERVIEW_PLACEMENT = 'interview_placement';

    public const string VISA_PROCESSING = 'visa_processing';

    public const string PRE_DEPARTURE = 'pre_departure';

    public const string READY_TO_TRAVEL = 'ready_to_travel';

    public const array WORKFLOW = [
        self::PENDING_REVIEW => ['sort_order' => 10, 'description' => 'GPA is reviewing your submitted application. An administrator must confirm it before it can progress.'],
        self::REGISTERED => ['sort_order' => 20, 'description' => 'Your Work & Travel application has been confirmed by an administrator.'],
        self::AWAITING_REGISTRATION_DOCUMENT => ['sort_order' => 30, 'description' => 'Follow GPA’s instructions to provide the registration document requested for your application.'],
        self::AWAITING_PROGRAM_FEE_PAYMENT => ['sort_order' => 40, 'description' => 'GPA is awaiting your programme fee payment and the supporting payment document.'],
        self::INTERVIEW_PLACEMENT => ['sort_order' => 50, 'description' => 'Complete your interview, job offer and sponsor documents.'],
        self::VISA_PROCESSING => ['sort_order' => 60, 'description' => 'Follow GPA’s instructions for your visa application and embassy appointment.'],
        self::PRE_DEPARTURE => ['sort_order' => 70, 'description' => 'Complete your pre-departure requirements and upload your flight details.'],
        self::READY_TO_TRAVEL => ['sort_order' => 80, 'description' => 'Your programme requirements have been completed. Prepare for your journey.'],
    ];

    /** @return Collection<int, self> */
    public static function workflow(): Collection
    {
        return self::query()->whereNotNull('sort_order')->orderBy('sort_order')->orderBy('id')->get();
    }

    protected function casts(): array
    {
        return ['sort_order' => 'integer'];
    }

    protected $table = 'code_work_and_travel_application_status';

    public static function forSubmission(bool $submitted): self
    {
        return self::query()->firstOrCreate(
            ['code' => $submitted ? self::PENDING_REVIEW : self::REGISTERED],
            ['name' => $submitted ? 'Pending review' : 'Registered'] + self::WORKFLOW[$submitted ? self::PENDING_REVIEW : self::REGISTERED],
        );
    }

    public function applications(): HasMany
    {
        return $this->hasMany(WorkTravelApplication::class, 'code_work_and_travel_application_status_id');
    }
}
