@extends('layouts.gpa-dashboard')
@section('title', 'Work & Travel documents — GPA')
@section('dashboard-content')
    <a class="fm-text-link" href="{{ route('gpa.account.work-travel') }}">← Back to My Work &amp; Travel</a>
    <div class="admin-page-heading"><div><p class="admin-eyebrow">APPLICATION #{{ $application->id }} · {{ $application->year }}</p><h1>Your documents</h1><p>Upload documents for your current stage and revisit your previous submissions.</p></div><span class="gpa-status-badge">{{ $application->status->name }}</span></div>
    @if ($errors->any())
        <div class="member-document-errors" role="alert"><strong>Check your files and try again.</strong><p>{{ $errors->first('documents') ?: 'Review the highlighted fields below. Please select your files again before submitting.' }}</p></div>
    @endif
    <section aria-labelledby="current-documents-heading" class="member-documents-section">
        @php($canUpload = $application->isSubmitted() && $application->confirmed_at && $documentTypes->isNotEmpty())
        @if ($canUpload)<form class="member-documents-form gpa-panel" method="post" enctype="multipart/form-data" action="{{ route('gpa.travel.documents.store', $application) }}">@csrf
            <header class="member-documents-form-heading"><span class="member-travel-icon" aria-hidden="true">@include('partials.admin.icon', ['name' => 'ticket'])</span><div><h2 id="current-documents-heading">Stage documents</h2><p>PDF, JPG, PNG or WebP · Up to 5 MB per file</p></div><span class="gpa-status-badge">{{ $documentTypes->count() }} {{ \Illuminate\Support\Str::plural('document', $documentTypes->count()) }}</span></header>
        @else<h2 id="current-documents-heading" class="sr-only">Stage documents</h2>@endif
        <div class="member-document-list">
            @if ($application->isSubmitted() && $application->confirmed_at)
                @forelse ($documentTypes as $type)
                    @php($uploaded = $application->documents->firstWhere('document_type_id', $type->id))
                    <div class="member-document-row">
                        <span class="member-document-row-number" aria-hidden="true">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                        <div class="member-document-row-info">
                            <label for="document-{{ $type->id }}">{{ $type->document_name }} <span class="member-document-requirement">{{ $type->is_required ? 'Required' : 'Optional' }}</span></label>
                            @if ($uploaded)<p>{{ $uploaded->original_name }} · <a href="{{ route('gpa.travel.documents.file', [$application, $uploaded]) }}" target="_blank" rel="noopener">View saved file ↗</a></p>@else<p>Not uploaded yet</p>@endif
                        </div>
                        @if (! $uploaded || $uploaded->uploaded_status_id === $application->code_work_and_travel_application_status_id)
                            <input id="document-{{ $type->id }}" name="documents[{{ $type->id }}]" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp" aria-label="{{ $uploaded ? 'Replace' : 'Upload' }} {{ $type->document_name }}" @error('documents.'.$type->id) aria-invalid="true" aria-describedby="document-{{ $type->id }}-error" @enderror>
                            @error('documents.'.$type->id)<p id="document-{{ $type->id }}-error" class="member-document-field-error">{{ $message }}</p>@enderror
                        @else<p class="member-document-lock">Previously submitted · View only</p>@endif
                    </div>
                @empty<div class="gpa-panel member-documents-empty"><span class="member-travel-icon">@include('partials.admin.icon', ['name' => 'check'])</span><h3>No uploads requested for this stage</h3><p>GPA will move your application forward when the current step is complete.</p></div>@endforelse
            @else<div class="gpa-panel member-documents-empty"><span class="member-travel-icon">@include('partials.admin.icon', ['name' => 'shield'])</span><h3>{{ $application->isSubmitted() ? 'Awaiting application confirmation' : 'Complete your application first' }}</h3><p>Stage document uploads become available after GPA confirms your application and moves it to a stage that requires documents.</p></div>@endif
        </div>
        @if ($canUpload)<div class="member-documents-submit"><p>Only selected files will be changed. Earlier stages stay view only.</p><button class="gpa-button gpa-button-gold" type="submit">Submit documents →</button></div></form>@endif
    </section>
    <details class="member-documents-section member-documents-history">
        @php($savedFileCount = $application->documents->count() + ($application->receiptPath() ? 1 : 0))
        <summary>Saved documents <span>{{ $savedFileCount }} {{ \Illuminate\Support\Str::plural('file', $savedFileCount) }} · View and download</span></summary>
        @forelse ($application->documents->groupBy('uploaded_status_id') as $stageDocuments)
            <div class="gpa-panel member-document-history"><header><h3>{{ $stageDocuments->first()->uploadedStatus->name }}</h3><span class="gpa-status-badge">{{ $stageDocuments->first()->uploaded_status_id === $application->code_work_and_travel_application_status_id ? 'Current stage' : 'View only' }}</span></header>
                @foreach ($stageDocuments as $document)<article class="member-document-history-row"><span class="member-travel-icon" aria-hidden="true">@include('partials.admin.icon', ['name' => 'ticket'])</span><div><h4>{{ $document->documentType->document_name }}</h4><p>{{ $document->original_name }}</p><small>{{ $document->updated_at->format('j M Y, g:i A') }} · {{ number_format($document->file_size / 1024, 1) }} KB</small></div><div class="gpa-actions"><a class="gpa-button gpa-button-outline" href="{{ route('gpa.travel.documents.file', [$application, $document]) }}" target="_blank" rel="noopener">View ↗</a><a class="gpa-button gpa-button-outline" href="{{ route('gpa.travel.documents.file', [$application, $document, 'download' => 1]) }}">Download</a></div></article>@endforeach
            </div>
        @empty
            @if (! $application->receiptPath())<div class="gpa-panel member-documents-empty"><h3>No uploaded documents yet</h3><p>Your submitted files will be collected here as your application progresses.</p></div>@endif
        @endforelse
        @if ($application->receiptPath())<div class="gpa-panel member-document-history"><header><h3>Application submission</h3><span class="gpa-status-badge">View only</span></header><article class="member-document-history-row"><span class="member-travel-icon">@include('partials.admin.icon', ['name' => 'ticket'])</span><div><h4>Payment receipt</h4><p>{{ $application->paymentDocument?->original_name ?: 'Application payment receipt' }}</p></div><div class="gpa-actions"><a class="gpa-button gpa-button-outline" href="{{ route('gpa.travel.documents.receipt', $application) }}" target="_blank" rel="noopener">View ↗</a><a class="gpa-button gpa-button-outline" href="{{ route('gpa.travel.documents.receipt', [$application, 'download' => 1]) }}">Download</a></div></article></div>@endif
    </details>
@endsection
