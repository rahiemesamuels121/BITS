<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreWorkTravelDocumentsRequest;
use App\Models\WorkTravelApplication;
use App\Models\WorkTravelDocument;
use App\Models\WorkTravelDocumentType;
use App\Services\WorkTravelDocumentFiles;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class WorkTravelDocumentController extends Controller
{
    public function __construct(private WorkTravelDocumentFiles $files) {}

    public function index(Request $request, WorkTravelApplication $application): View
    {
        $this->assertOwner($request, $application);
        $application->load(['status', 'documents.documentType', 'documents.uploadedStatus', 'paymentDocument']);

        return view('gpa.travel-documents', [
            'application' => $application,
            'documentTypes' => WorkTravelDocumentType::with('requiredStatus')->where('is_active', true)
                ->where('required_status_id', $application->code_work_and_travel_application_status_id)->orderBy('id')->get(),
        ]);
    }

    public function store(StoreWorkTravelDocumentsRequest $request, WorkTravelApplication $application): JsonResponse|RedirectResponse
    {
        $data = $request->validated();
        $paths = [];
        $oldPaths = [];
        try {
            DB::transaction(function () use ($request, $application, $data, &$paths, &$oldPaths): void {
                $record = WorkTravelApplication::query()->lockForUpdate()->findOrFail($application->id);
                $this->assertOwner($request, $record);
                abort_unless($record->isSubmitted() && $record->confirmed_at, 403, 'Documents can only be uploaded for your current application stage.');
                $typeIds = array_keys($data['documents']);
                foreach ($typeIds as $typeId) {
                    abort_unless(ctype_digit((string) $typeId) && (int) $typeId > 0 && (string) (int) $typeId === (string) $typeId, 403, 'Choose documents for your current application stage.');
                }
                $types = WorkTravelDocumentType::whereIn('id', $typeIds)->where('is_active', true)
                    ->where('required_status_id', $record->code_work_and_travel_application_status_id)->get()->keyBy('id');
                abort_unless($types->count() === count($typeIds), 403, 'Documents can only be uploaded for your current application stage.');
                $existing = $record->documents()->whereIn('document_type_id', $typeIds)->get()->keyBy('document_type_id');
                foreach ($existing as $document) {
                    abort_unless($document->uploaded_status_id === $record->code_work_and_travel_application_status_id, 403, 'Documents from previous stages cannot be changed.');
                }
                foreach ($data['documents'] as $typeId => $file) {
                    $document = $existing->get($typeId);
                    if ($document) {
                        $oldPaths[] = $document->file_path;
                    }
                    $directory = 'work-travel/'.$record->id.'/documents';
                    $path = $directory.'/'.$file->hashName();
                    $paths[] = $path;
                    if (! $file->storeAs($directory, $file->hashName(), 'local')) {
                        throw new RuntimeException('Work & Travel document storage failed.');
                    }
                    if (! $document) {
                        $document = new WorkTravelDocument;
                        $document->application()->associate($record);
                        $document->documentType()->associate($types->get($typeId));
                    }
                    $document->fill(['file_path' => $path, 'original_name' => $file->getClientOriginalName(),
                        'mime_type' => $file->getMimeType(), 'file_size' => $file->getSize(),
                        'uploaded_status_id' => $record->code_work_and_travel_application_status_id])->save();
                }
            });
        } catch (Throwable $exception) {
            $this->files->delete($paths);
            if ($exception instanceof HttpExceptionInterface) {
                throw $exception;
            }
            report($exception);
            $message = 'We couldn’t save your documents. Your saved files are unchanged. Please select your files and try again.';

            return $request->expectsJson()
                ? response()->json(['message' => $message], 503)
                : to_route('gpa.travel.documents', $application)->withErrors(['documents' => $message]);
        }
        $this->files->delete($oldPaths);

        return to_route('gpa.travel.documents', $application)->with('status', 'Documents submitted successfully.');
    }

    public function file(Request $request, WorkTravelApplication $application, WorkTravelDocument $document): StreamedResponse
    {
        if (! $request->routeIs('admin.*')) {
            $this->assertOwner($request, $application);
        }
        abort_unless($document->application_id === $application->id, 404);

        return $this->files->stream($document->file_path, $request->boolean('download'));
    }

    public function receipt(Request $request, WorkTravelApplication $application): StreamedResponse
    {
        $this->assertOwner($request, $application);
        abort_unless($application->receiptPath(), 404);

        return $this->files->stream($application->receiptPath(), $request->boolean('download'));
    }

    private function assertOwner(Request $request, WorkTravelApplication $application): void
    {
        abort_unless($application->user_id === $request->user()->id, 404);
    }
}
