<?php

namespace App\Http\Controllers;

use App\Models\CodeWorkAndTravelApplicationStatus;
use App\Models\WorkTravelApplication;
use App\Services\WorkTravelDocumentFiles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminWorkTravelController extends Controller
{
    public function __construct(private WorkTravelDocumentFiles $files) {}

    public function index(): View
    {
        return view('admin.travel.index', ['applications' => WorkTravelApplication::with(['user', 'status'])->latest('id')->paginate(20)]);
    }

    public function show(WorkTravelApplication $application): View
    {
        $application->load(['user', 'status', 'confirmedBy', ...array_keys(WorkTravelApplication::APPLICATION_STEPS), 'emergencyContacts', 'review', 'paymentDetails', 'paymentDocument', 'documents.documentType', 'documents.uploadedStatus']);
        $documents = [];
        if ($path = $application->receiptPath()) {
            $metadata = $this->files->metadata($path);
            $documents[] = [
                'name' => $application->paymentDocument?->original_name ?: 'Payment receipt',
                'type' => 'Payment receipt',
                ...$metadata,
                'uploaded_at' => $application->paymentDocument?->created_at ?? $application->submitted_at,
                'preview_url' => route('admin.travel.receipt.preview', $application),
                'download_url' => route('admin.travel.receipt', $application),
            ];
        }

        foreach ($application->documents as $document) {
            $metadata = $this->files->metadata($document->file_path);
            $documents[] = [
                'name' => $document->original_name,
                'type' => $document->documentType->document_name.' · '.$document->uploadedStatus->name,
                ...$metadata, 'uploaded_at' => $document->updated_at,
                'preview_url' => route('admin.travel.documents.file', [$application, $document]),
                'download_url' => route('admin.travel.documents.file', [$application, $document, 'download' => 1]),
            ];
        }

        return view('admin.travel.show', ['workTravelStatuses' => CodeWorkAndTravelApplicationStatus::workflow(), 'application' => $application, 'documents' => $documents]);
    }

    public function confirm(Request $request, WorkTravelApplication $application): RedirectResponse
    {
        $confirmed = DB::transaction(function () use ($request, $application): bool {
            $record = WorkTravelApplication::query()->lockForUpdate()->findOrFail($application->id);
            abort_unless($record->isSubmitted(), 422, 'The member must submit their application before it can be confirmed.');
            if ($record->confirmed_at !== null) {
                return false;
            }
            abort_unless($record->status->code === CodeWorkAndTravelApplicationStatus::PENDING_REVIEW, 422, 'Only applications pending review can be confirmed.');
            $record->status()->associate(CodeWorkAndTravelApplicationStatus::where('code', CodeWorkAndTravelApplicationStatus::REGISTERED)->firstOrFail());
            $record->confirmedBy()->associate($request->user());
            $record->confirmed_at = now();
            $record->save();

            return true;
        });

        return to_route('admin.travel.show', $application)->with('status', $confirmed ? 'Application confirmed. The member is now registered.' : 'This application has already been confirmed.');
    }

    public function advanceStatus(Request $request, WorkTravelApplication $application): RedirectResponse
    {
        $data = $request->validate(['status_id' => ['required', 'integer', Rule::exists('code_work_and_travel_application_status', 'id')->whereNotNull('sort_order')]]);
        DB::transaction(function () use ($application, $data): void {
            $record = WorkTravelApplication::query()->lockForUpdate()->findOrFail($application->id);
            abort_unless($record->isSubmitted() && $record->confirmed_at !== null, 422, 'Confirm the submitted application before advancing its status.');
            $journey = $record->statusJourney(CodeWorkAndTravelApplicationStatus::workflow());
            abort_unless($journey['next'] && $journey['next']->id === (int) $data['status_id'], 422, 'Choose the next application status. Steps cannot be skipped.');
            $record->status()->associate($journey['next']);
            $record->save();
        });

        return to_route('admin.travel.show', $application)->with('status', 'Application moved to the next status.');
    }

    public function update(Request $request, WorkTravelApplication $application): RedirectResponse
    {
        abort_unless($application->isSubmitted(), 422, 'The member has not submitted their application yet.');
        abort_unless($application->confirmed_at !== null, 422, 'Confirm the application before updating its progress.');
        $data = $request->validate([
            'stage' => ['required', Rule::in(array_keys(config('gpa-application.stage_descriptions')))],
            'status' => ['required', Rule::in(['NOT_STARTED', 'IN_PROGRESS', 'ACTION_REQUIRED', 'COMPLETED'])],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        DB::transaction(function () use ($application, $data): void {
            $record = WorkTravelApplication::query()->lockForUpdate()->findOrFail($application->id);
            $stages = $record->stages;
            foreach ($stages as &$stage) {
                if ($stage['stagecode'] !== $data['stage']) {
                    continue;
                }
                $stage['statuscode'] = $data['status'];
                $stage['statusname'] = ucwords(strtolower(str_replace('_', ' ', $data['status'])));
                $stage['notes'] = $data['notes'] ?? null;
                $stage['startedat'] = $data['status'] === 'NOT_STARTED' ? null : ($stage['startedat'] ?? now()->toIso8601String());
                $stage['completedat'] = $data['status'] === 'COMPLETED' ? now()->toIso8601String() : null;
            }
            unset($stage);
            $record->update(['stages' => $stages]);
        });

        return back()->with('status', 'Application progress updated.');
    }

    public function receipt(WorkTravelApplication $application): StreamedResponse
    {
        return $this->files->stream($application->receiptPath(), true, 'payment-receipt');
    }

    public function previewReceipt(WorkTravelApplication $application): StreamedResponse
    {
        return $this->files->stream($application->receiptPath(), false, 'payment-receipt');
    }
}
