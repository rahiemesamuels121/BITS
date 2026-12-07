<?php

namespace App\Http\Requests;

use App\Models\WorkTravelApplication;
use App\Models\WorkTravelDocumentType;
use Illuminate\Foundation\Http\FormRequest;

class StoreWorkTravelDocumentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $application = $this->route('application');
        abort_unless($application instanceof WorkTravelApplication && $application->user_id === $this->user()?->id, 404);

        return true;
    }

    protected function getRedirectUrl(): string
    {
        return route('gpa.travel.documents', $this->route('application'));
    }

    /** @return array<string, mixed> */
    public function validationData(): array
    {
        return ['documents' => $this->file('documents', $this->input('documents'))];
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'documents' => ['required', 'array', 'min:1', 'max:20'],
            'documents.*' => ['bail', 'required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'extensions:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'documents.required' => 'Choose at least one file to submit.',
            'documents.array' => 'Choose your files using the document fields below.',
            'documents.min' => 'Choose at least one file to submit.',
            'documents.max' => 'Submit no more than 20 documents at a time.',
            'documents.*.required' => 'Choose a file for :attribute, or leave it out of this submission.',
            'documents.*.file' => ':attribute could not be read. Choose the file again.',
            'documents.*.uploaded' => ':attribute could not be uploaded. Choose a file under 5 MB and try again.',
            'documents.*.mimes' => ':attribute must be a PDF, JPG, PNG or WebP file.',
            'documents.*.extensions' => ':attribute must have a .pdf, .jpg, .jpeg, .png or .webp filename extension.',
            'documents.*.max' => ':attribute must be 5 MB or smaller.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        $attributes = ['documents' => 'documents', 'documents.*' => 'The document'];
        foreach (WorkTravelDocumentType::where('required_status_id', $this->route('application')->code_work_and_travel_application_status_id)
            ->where('is_active', true)->get(['id', 'document_name']) as $type) {
            $attributes['documents.'.$type->id] = $type->document_name;
        }

        return $attributes;
    }
}
