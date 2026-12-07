<?php

namespace App\Services;

use App\Models\WorkTravelApplication;
use App\Models\WorkTravelEmergencyContact;
use App\Models\WorkTravelPayment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class WorkTravelApplicationService
{
    /** @param array<string, mixed> $application
     * @param  array<string, mixed>  $payment
     */
    public function create(int $userId, int $year, array $application, array $payment, string $receiptPath, ?UploadedFile $receipt = null): WorkTravelApplication
    {
        return DB::transaction(function () use ($userId, $year, $application, $payment, $receiptPath, $receipt): WorkTravelApplication {
            $record = WorkTravelApplication::firstOrCreate(['user_id' => $userId, 'year' => $year], ['stages' => []]);
            $this->saveSteps($record, $application, $payment, $receiptPath, $receipt);

            return $record->refresh();
        });
    }

    /** @param array<string, mixed> $application
     * @param  array<string, mixed>  $payment
     */
    public function saveSteps(WorkTravelApplication $record, array $application, array $payment, string $receiptPath, ?UploadedFile $receipt = null): bool
    {
        return DB::transaction(function () use ($record, $application, $payment, $receiptPath, $receipt): bool {
            $record = WorkTravelApplication::query()->lockForUpdate()->findOrFail($record->id);
            if ($record->review()->exists()) {
                return false;
            }
            $remaining = array_change_key_case($application, CASE_LOWER);
            foreach (WorkTravelApplication::APPLICATION_STEPS as $relation => $model) {
                $values = [];
                foreach ($model::FIELD_MAP as $key => $column) {
                    $values[$column] = $remaining[$key] ?? null;
                    unset($remaining[$key]);
                }
                $record->{$relation}()->create($values);
            }
            foreach ([1, 2] as $number) {
                $values = ['contact_number' => $number];
                foreach (WorkTravelEmergencyContact::FIELD_MAP as $key => $column) {
                    $source = 'emergency'.$number.$key;
                    $values[$column] = $remaining[$source] ?? null;
                    unset($remaining[$source]);
                }
                $record->emergencyContacts()->create($values);
            }
            $values = [];
            foreach (WorkTravelPayment::FIELD_MAP as $key => $column) {
                $values[$column] = $payment[$key] ?? null;
            }
            $record->paymentDocument()->create([
                'amount_paid' => $values['amount_paid'], 'currency_code' => $values['currency_code'], 'payment_reference' => $values['payment_reference'],
                'file_path' => $receiptPath, 'original_name' => $receipt?->getClientOriginalName(),
                'mime_type' => $receipt?->getMimeType(), 'file_size' => $receipt?->getSize(),
            ]);
            unset($values['amount_paid'], $values['currency_code'], $values['payment_reference']);
            $record->paymentDetails()->create($values);
            $submittedAt = $record->submitted_at ?? ($record->application !== null ? $record->created_at : now());
            $record->review()->create([
                'additional_data' => $remaining,
                'additional_payment_data' => array_diff_key($payment, WorkTravelPayment::FIELD_MAP),
                'submitted_at' => $submittedAt,
            ]);
            $record->update(['application' => null, 'payment' => null, 'receipt_path' => null, 'submitted_at' => $submittedAt, 'stages' => $record->stages ?: WorkTravelApplication::initialStages()]);

            return true;
        });
    }
}
