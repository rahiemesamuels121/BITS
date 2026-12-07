@extends('layouts.gpa-dashboard')
@section('title', 'Service Registration | GPA Caribbean')
@section('dashboard-content')
    <header class="gpa-dashboard-heading"><div><p class="gpa-eyebrow">Member services</p><h1>{{ $service->name }}</h1><p>Register your interest in this service.</p></div></header>
    <section class="gpa-panel gpa-stack">
        @if ($service->description)<p>{{ $service->description }}</p>@endif
        @if ($registration)
            <span class="gpa-card-icon" aria-hidden="true">@include('partials.admin.icon', ['name' => 'check'])</span>
            <h2>You’re registered</h2><p>Your request for this service was saved on {{ $registration->created_at->format('j M Y') }}.</p>
            <a class="gpa-button gpa-button-gold" href="{{ route('gpa.account.services') }}">View my services →</a>
        @else
            <h2>Sign up for this service</h2>
            <form class="gpa-stack" method="post" action="{{ route('gpa.service-registration.store', $service) }}">
                @csrf
                <div class="gpa-field-grid">
                    <label class="gpa-field">First name<input name="FirstName" value="{{ old('FirstName', auth()->user()->first_name) }}" maxlength="255" autocomplete="given-name" required></label>
                    <label class="gpa-field">Last name<input name="LastName" value="{{ old('LastName', auth()->user()->last_name) }}" maxlength="255" autocomplete="family-name" required></label>
                </div>
                <label class="gpa-field">Organisation (optional)<input name="Organization" value="{{ old('Organization', auth()->user()->organization) }}" maxlength="255" autocomplete="organization"></label>
                <label class="gpa-field">Email address<input type="email" name="Email" value="{{ old('Email', auth()->user()->email) }}" maxlength="254" autocomplete="email" required></label>
                <label class="gpa-field">Phone number<input type="tel" name="PhoneNumber" value="{{ old('PhoneNumber', auth()->user()->telephone) }}" maxlength="60" autocomplete="tel" required></label>
                <button class="gpa-button gpa-button-gold" type="submit">Register for this service →</button>
            </form>
        @endif
    </section>
@endsection
