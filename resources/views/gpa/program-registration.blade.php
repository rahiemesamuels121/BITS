@extends('layouts.gpa')

@section('title', 'Program Registration | GPA Caribbean')

@section('content')
    <section class="gpa-page-hero">
        <div class="gpa-container">
            <p class="gpa-eyebrow">Training Registration</p>
            <h1>Register for the {{ $programName }} Training Program</h1>
            <p>Complete the registration form below to reserve your place in the upcoming training session. We'll contact you with confirmation and additional program details.</p>
            <ul class="gpa-reg-features">
                <li>Beginner Friendly</li>
                <li>Hands-on Practical Training</li>
                <li>Certificate of Participation</li>
            </ul>
        </div>
    </section>
    <section class="gpa-container gpa-section gpa-narrow" data-private-page>
        @if ($registration)
            <div class="gpa-panel gpa-stack" role="status">
                <span class="gpa-card-icon" aria-hidden="true">@include('partials.admin.icon', ['name' => 'check'])</span>
                <h2>You have already applied for this programme</h2>
                @if (session('gpa.status'))<p>{{ session('gpa.status') }}</p>@endif
                <p>Your application for {{ $programName }} was received on {{ $registration->created_at->format('j M Y') }}. Each member can apply only once.</p>
                <a class="gpa-button gpa-button-gold" href="{{ route('gpa.account.programs') }}">View my programmes →</a>
            </div>
        @else
        <form class="gpa-panel gpa-stack" method="post" action="{{ route('gpa.program-registration.store') }}">
            @csrf
            <input type="hidden" name="program_id" value="{{ $programId }}">
            <h2>Program Registration</h2>
            <p>Please complete all required information.</p>
            @if ($programId === null)
                <p class="gpa-notice" role="status">Choose a programme from the catalogue before registering.</p>
            @endif
            @if (session('gpa.status'))
                <p class="gpa-notice" role="status">{{ session('gpa.status') }}</p>
            @endif
            @if ($errors->any())
                <ul class="gpa-error" role="alert">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif
            <dl class="gpa-description-list gpa-field-grid">
                <div><dt>Start date</dt><dd>{{ $programDate ? date_create_immutable($programDate)->format('j M Y, g:i A') : 'To be confirmed' }}</dd></div>
                <div><dt>Duration</dt><dd>{{ $programDuration }}</dd></div>
            </dl>
            <div class="gpa-field-grid">
                <label class="gpa-field">First Name<input name="FirstName" value="{{ old('FirstName') }}" autocomplete="given-name" required></label>
                <label class="gpa-field">Last Name<input name="LastName" value="{{ old('LastName') }}" autocomplete="family-name" required></label>
                <label class="gpa-field gpa-span">Organization<input name="Organization" value="{{ old('Organization') }}" autocomplete="organization"></label>
                <label class="gpa-field gpa-span">Email Address<input type="email" name="Email" value="{{ old('Email') }}" autocomplete="email" required></label>
                <label class="gpa-field gpa-span">Phone Number<input type="tel" name="PhoneNumber" value="{{ old('PhoneNumber', auth()->user()->telephone) }}" autocomplete="tel" required></label>
                <label class="gpa-field gpa-span">Programme<input id="programme-name" value="{{ $programName }}" readonly aria-readonly="true"></label>
            </div>
            <button class="gpa-button gpa-button-gold" type="submit" @disabled($programId === null)>Register Now</button>
            <a class="gpa-text-link" href="{{ route('gpa.programs') }}">Browse programmes</a>
        </form>
        @endif
    </section>
@endsection
