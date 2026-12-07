@extends('layouts.admin')
@section('title', 'Applicant details — '.$record->name.' — GPA')
@section('content')
    @php($details = $registration->details)
    @php($applicantName = trim(($details['FirstName'] ?? '').' '.($details['LastName'] ?? '')) ?: ($registration->user?->name ?? 'Removed account'))
    <a class="fm-text-link" href="{{ route('admin.content.show', ['type' => $type, 'record' => $record->id]) }}">← Back to applications</a>
    <div class="admin-page-heading content-list-heading"><div><p class="admin-eyebrow">APPLICATION #{{ $registration->id }}</p><h1>{{ $applicantName }}</h1><p>{{ $record->name }} · Submitted {{ $registration->created_at->format('j M Y, g:i A') }}</p></div></div>
    <section class="admin-card content-editor">
        <div class="content-editor-heading"><h2>Submitted details</h2><p>Information provided when applying for this {{ $type === 'programmes' ? 'programme' : 'service' }}.</p></div>
        <dl class="content-applicant-details">
            @foreach (['FirstName' => 'First name', 'LastName' => 'Last name', 'Email' => 'Email address', 'PhoneNumber' => 'Phone number', 'Organization' => 'Organization'] as $key => $label)
                <div><dt>{{ $label }}</dt><dd>{{ ($details[$key] ?? null) ?: '—' }}</dd></div>
            @endforeach
        </dl>
    </section>
    <section class="admin-card content-editor">
        <div class="content-editor-heading"><h2>Member profile</h2><p>Current contact information on the member’s account.</p></div>
        <dl class="content-applicant-details">
            <div><dt>Account name</dt><dd>{{ $registration->user?->name ?? 'Removed account' }}</dd></div>
            <div><dt>Account email</dt><dd>{{ $registration->user?->email ?? '—' }}</dd></div>
            <div><dt>Telephone</dt><dd>{{ $registration->user?->telephone ?: '—' }}</dd></div>
            <div><dt>Address</dt><dd>{{ $registration->user?->address ?: '—' }}</dd></div>
            <div><dt>Organization</dt><dd>{{ $registration->user?->organization ?: '—' }}</dd></div>
        </dl>
    </section>
@endsection
