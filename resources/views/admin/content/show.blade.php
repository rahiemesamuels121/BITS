@extends('layouts.admin')
@section('title', $record->name.' — Applications — GPA')
@section('content')
    <a class="fm-text-link" href="{{ route('admin.content.index', $type) }}">← Back to {{ strtolower($title) }}</a>
    <div class="admin-page-heading content-list-heading">
        <div><p class="admin-eyebrow">{{ strtoupper($title) }}</p><h1>{{ $record->name }}</h1><p>{{ $registrations->total() }} {{ \Illuminate\Support\Str::plural('application', $registrations->total()) }} received</p></div>
        <a class="admin-button" href="{{ route('admin.content.edit', ['type' => $type, 'record' => $record->id]) }}">Edit {{ $type === 'programmes' ? 'programme' : 'service' }}</a>
    </div>
    <section class="admin-card content-editor">
        <div class="content-editor-heading"><h2>Overview</h2><p>{{ $record->description ?: 'No description provided.' }}</p></div>
        @if ($type === 'programmes')
            <dl class="content-applicant-details"><div><dt>Start date</dt><dd>{{ $record->starts_at?->format('j M Y, g:i A') ?? 'To be confirmed' }}</dd></div><div><dt>Duration</dt><dd>{{ $record->durationLabel() }}</dd></div></dl>
        @endif
    </section>
    <section class="admin-card applications-card" aria-labelledby="applications-heading">
        <header class="applications-card-header">
            <div><p class="admin-eyebrow">MEMBER INTEREST</p><h2 id="applications-heading">Applications <span class="applications-count">{{ $registrations->total() }}</span></h2><p>Every applicant, organised in one place.</p></div>
            <span class="applications-card-icon">@include('partials.admin.icon', ['name' => 'users'])</span>
        </header>
        @if ($registrations->isNotEmpty())
            <div class="admin-table-scroll">
                <table class="admin-table applications-table">
                    <caption class="sr-only">Applications for {{ $record->name }}</caption>
                    <thead><tr><th scope="col">Applicant</th><th scope="col">Contact</th><th scope="col">Organization</th><th scope="col">Applied</th><th scope="col"><span class="sr-only">Action</span></th></tr></thead>
                    <tbody>
                        @foreach ($registrations as $registration)
                            @php
                                $details = $registration->details;
                                $applicantName = trim(($details['FirstName'] ?? '').' '.($details['LastName'] ?? '')) ?: ($registration->user?->name ?? 'Removed account');
                            @endphp
                            <tr>
                                <th scope="row"><div class="applications-person"><span class="applications-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($details['FirstName'] ?? $applicantName, 0, 1).mb_substr($details['LastName'] ?? '', 0, 1)) }}</span><div><a href="{{ route('admin.content.application', ['type' => $type, 'record' => $record->id, 'application' => $registration->id]) }}">{{ $applicantName }}</a><small>Application #{{ $registration->id }}</small></div></div></th>
                                <td><span class="applications-email">{{ $details['Email'] ?? $registration->user?->email ?? '—' }}</span><small class="applications-secondary">{{ $details['PhoneNumber'] ?? 'No phone provided' }}</small></td>
                                <td>{{ ($details['Organization'] ?? null) ?: '—' }}</td>
                                <td><time datetime="{{ $registration->created_at->toIso8601String() }}">{{ $registration->created_at->format('j M Y') }}</time><small class="applications-secondary">{{ $registration->created_at->format('g:i A') }}</small></td>
                                <td><a class="applications-view" href="{{ route('admin.content.application', ['type' => $type, 'record' => $record->id, 'application' => $registration->id]) }}" aria-label="View application for {{ $applicantName }}">View details @include('partials.admin.icon', ['name' => 'arrow'])</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <footer class="applications-pagination">
                <p>Showing <strong>{{ $registrations->firstItem() }}–{{ $registrations->lastItem() }}</strong> of <strong>{{ $registrations->total() }}</strong> applicants</p>
                <nav aria-label="Application pages">
                    @if ($registrations->onFirstPage())<span aria-disabled="true">← Previous</span>@else<a href="{{ $registrations->previousPageUrl() }}" rel="prev">← Previous</a>@endif
                    <span class="applications-page-number">{{ $registrations->currentPage() }} / {{ $registrations->lastPage() }}</span>
                    @if ($registrations->hasMorePages())<a href="{{ $registrations->nextPageUrl() }}" rel="next">Next →</a>@else<span aria-disabled="true">Next →</span>@endif
                </nav>
            </footer>
        @else
            <div class="applications-empty"><span class="applications-card-icon">@include('partials.admin.icon', ['name' => 'users'])</span><h3>No applications yet.</h3><p>Member applications will appear here once submitted.</p></div>
        @endif
    </section>
@endsection
