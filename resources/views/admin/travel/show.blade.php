@extends('layouts.admin')
@section('title', 'Review Work & Travel — GPA')
@section('content')
    @php
        $answers = $application->applicationData();
        $payment = $application->paymentData();
        $nextStatus = $application->statusJourney($workTravelStatuses)['next'];
    @endphp
    <a class="fm-text-link" href="{{ route('admin.travel.index') }}">← Back to applications</a>
    <div class="admin-page-heading content-list-heading travel-review-page-heading">
        <div><p class="admin-eyebrow">WORK &amp; TRAVEL {{ $application->year }} · APPLICATION #{{ $application->id }}</p><h1>{{ $application->user?->name ?? 'Applicant' }}</h1><p>{{ $answers['email'] ?? $application->user?->email }} · {{ $application->submitted_at ? 'Submitted '.$application->submitted_at->format('j M Y, g:i A') : 'Application not yet submitted' }}</p></div>
        <span class="gpa-status-badge">{{ $application->status->name }}</span>
    </div>
    <nav class="travel-review-nav" aria-label="Application sections"><a href="#review-personal">Personal</a><a href="#review-university">University</a><a href="#review-emergency">Emergency contacts</a><a href="#review-programme">Programme</a><a href="#review-acknowledgements">Acknowledgements</a><a href="#review-payment">Payment</a><a href="#review-documents">Documents</a><a href="#review-journey">Journey</a></nav>
    @if (! $application->isSubmitted())<div class="fm-share-banner">This member is registered and has not submitted their application yet.</div>@endif
    <div class="travel-review-layout">
        <div class="travel-review-main">
            @foreach ([['personal', '01', 'Personal information', 'Applicant profile, contact details and social media.', config('gpa-application.personal'), 'users'], ['university', '02', 'University information', 'Academic details and proposed travel dates.', config('gpa-application.university'), 'education']] as [$sectionId, $number, $sectionTitle, $caption, $reviewFields, $icon])
                <section class="admin-card travel-review-card" id="review-{{ $sectionId }}"><header class="travel-review-card-heading"><span class="travel-review-section-icon" aria-hidden="true">@include('partials.admin.icon', ['name' => $icon])</span><div><p>STEP {{ $number }}</p><h2>{{ $sectionTitle }}</h2><small>{{ $caption }}</small></div></header>@include('admin.travel.details-grid', ['reviewFields' => $reviewFields, 'reviewPrefix' => ''])</section>
            @endforeach
            <section class="admin-card travel-review-card" id="review-emergency"><header class="travel-review-card-heading"><span class="travel-review-section-icon" aria-hidden="true">@include('partials.admin.icon', ['name' => 'phone'])</span><div><p>STEP 03</p><h2>Emergency contacts</h2><small>People to contact on behalf of the applicant.</small></div></header>
                @foreach ([1, 2] as $contact)<div class="travel-review-contact"><h3>Contact {{ $contact }}</h3>@include('admin.travel.details-grid', ['reviewFields' => config('gpa-application.emergency'), 'reviewPrefix' => 'Emergency'.$contact])</div>@endforeach
            </section>
            <section class="admin-card travel-review-card" id="review-programme"><header class="travel-review-card-heading"><span class="travel-review-section-icon" aria-hidden="true">@include('partials.admin.icon', ['name' => 'airplane'])</span><div><p>STEP 04</p><h2>Programme details</h2><small>Travel history, identity details and participation information.</small></div></header>@include('admin.travel.details-grid', ['reviewFields' => config('gpa-application.programme'), 'reviewPrefix' => ''])</section>
            <section class="admin-card travel-review-card" id="review-acknowledgements"><header class="travel-review-card-heading"><span class="travel-review-section-icon" aria-hidden="true">@include('partials.admin.icon', ['name' => 'check'])</span><div><p>STEP 05</p><h2>Acknowledgements</h2><small>Applicant declarations and signature.</small></div></header>@include('admin.travel.details-grid', ['reviewFields' => ['AllAcknowledgementsApproved' => ['Acknowledgements approved'], 'ApplicantSignature' => ['Applicant signature'], 'SignatureDate' => ['Signature date', 'date'], 'Initials' => ['Acknowledgement initials']], 'reviewPrefix' => ''])</section>
            @if (filled($answers['receivedby'] ?? null) || filled($answers['receiveddate'] ?? null))<section class="admin-card travel-review-card"><header class="travel-review-card-heading"><div><h2>Office details</h2></div></header>@include('admin.travel.details-grid', ['reviewFields' => config('gpa-application.office'), 'reviewPrefix' => ''])</section>@endif
        </div>
        <aside class="travel-review-aside" aria-label="Review actions and payment">
            <section class="admin-card travel-review-card travel-review-confirmation"><header class="travel-review-card-heading"><span class="travel-review-section-icon" aria-hidden="true">@include('partials.admin.icon', ['name' => 'shield'])</span><div><h2>Application confirmation</h2><small>{{ $application->status->name }}</small></div></header><div class="travel-review-action-body">
                @if ($application->confirmed_at)<p>Confirmed by {{ $application->confirmedBy?->name ?? 'Administrator' }} on {{ $application->confirmed_at->format('j M Y, g:i A') }}.</p>
                @elseif ($application->isSubmitted() && $application->status->code === \App\Models\CodeWorkAndTravelApplicationStatus::PENDING_REVIEW)<p>Review the submitted details and receipt, then confirm the member’s registration.</p><form method="post" action="{{ route('admin.travel.confirm', $application) }}">@csrf<button class="admin-button admin-button-primary" type="submit">Confirm application</button></form>
                @else<p>{{ $application->isSubmitted() ? 'This application is not currently awaiting confirmation.' : 'The member must submit the form before you can confirm it.' }}</p>@endif
            </div></section>
            <section class="admin-card travel-review-card" id="review-payment"><header class="travel-review-card-heading"><span class="travel-review-section-icon" aria-hidden="true">@include('partials.admin.icon', ['name' => 'ticket'])</span><div><p>STEP 06</p><h2>Payment &amp; receipt</h2><small>Payment information submitted for review.</small></div></header>
                <div class="travel-review-payment-amount"><small>AMOUNT PAID</small><strong>{{ $payment['CurrencyCode'] ?? '' }} {{ isset($payment['AmountPaid']) ? number_format((float) $payment['AmountPaid'], 2) : '—' }}</strong></div>
                <dl class="travel-review-fields travel-review-fields-single">@foreach (['PaymentReference' => 'Payment reference', 'SubmittedAt' => 'Payment date', 'Notes' => 'Notes'] as $key => $label)<div class="travel-review-field"><dt>{{ $label }}</dt><dd>{{ ($payment[$key] ?? null) ?: 'Not provided' }}</dd></div>@endforeach</dl>
                @if ($application->receiptPath())<div class="travel-review-action-body"><a class="admin-button" href="{{ route('admin.travel.receipt', $application) }}">@include('partials.admin.icon', ['name' => 'download']) Download payment receipt</a></div>@endif
            </section>
        </aside>
    </div>
    @include('admin.travel.documents')
    <section class="admin-card travel-review-card travel-review-journey" id="review-journey">
        @include('partials.application-status-journey', ['journeyApplication' => $application])
        @if ($application->confirmed_at && $nextStatus)<form class="fm-create-actions" method="post" action="{{ route('admin.travel.status', $application) }}">@csrf<input type="hidden" name="status_id" value="{{ $nextStatus->id }}"><button class="admin-button admin-button-primary status-advance-button" type="submit">Move to {{ $nextStatus->name }}</button></form>@elseif (! $application->confirmed_at)<p>Confirm the submitted application before advancing its status.</p>@endif
    </section>
@endsection
