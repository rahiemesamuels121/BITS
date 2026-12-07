<section class="admin-card travel-review-card travel-review-documents" id="review-documents" aria-labelledby="documents-heading">
    <header class="travel-review-card-heading">
        <span class="travel-review-section-icon" aria-hidden="true">@include('partials.admin.icon', ['name' => 'ticket'])</span>
        <div><p>APPLICATION FILES</p><h2 id="documents-heading">Documents <span class="travel-document-count">{{ count($documents) }}</span></h2><small>Review files uploaded with this application. Documents are accessible to administrators only.</small></div>
    </header>
    @forelse ($documents as $document)
        <article class="travel-document">
            <div class="travel-document-summary">
                <span class="travel-document-format">{{ $document['mime_type'] === 'application/pdf' ? 'PDF' : (str_starts_with($document['mime_type'] ?? '', 'image/') ? 'IMG' : 'FILE') }}</span>
                <div class="travel-document-info"><p>{{ $document['type'] }}</p><h3>{{ $document['name'] }}</h3><small>{{ $document['uploaded_at']?->format('j M Y, g:i A') ?? 'Upload date unavailable' }} @if ($document['size'] !== null) · {{ number_format($document['size'] / 1024, 1) }} KB @endif</small></div>
                @if ($document['available'])
                    <div class="travel-document-actions">
                        @if ($document['previewable'])<a class="admin-button admin-button-primary" href="{{ $document['preview_url'] }}" target="_blank" rel="noopener">@include('partials.admin.icon', ['name' => 'eye']) Review document <span class="sr-only">(opens in a new tab)</span></a>@endif
                        <a class="admin-button" href="{{ $document['download_url'] }}">@include('partials.admin.icon', ['name' => 'download']) Download</a>
                    </div>
                @else
                    <span class="travel-document-unavailable">File unavailable</span>
                @endif
            </div>
            @if ($document['available'] && in_array($document['mime_type'], ['image/jpeg', 'image/png', 'image/webp'], true))
                <details class="travel-document-preview"><summary>Show image preview</summary><a href="{{ $document['preview_url'] }}" target="_blank" rel="noopener" aria-label="Open document image in a new tab"><img src="{{ $document['preview_url'] }}" alt="{{ $document['type'] }}" loading="lazy"></a></details>
            @elseif ($document['available'])
                <p class="travel-document-hint">Open the document to review it at full size in a new tab.</p>
            @endif
        </article>
    @empty
        <div class="travel-documents-empty"><span class="travel-review-section-icon">@include('partials.admin.icon', ['name' => 'ticket'])</span><h3>No documents uploaded yet</h3><p>Files will appear here when the member uploads documents for their application.</p></div>
    @endforelse
</section>
