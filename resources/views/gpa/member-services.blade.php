@extends('layouts.gpa-dashboard')
@section('title', 'My Services | GPA Caribbean')
@section('dashboard-content')
    <header class="gpa-dashboard-heading"><div><p class="gpa-eyebrow">Member workspace</p><h1>Services</h1><p>Manage your service registrations and explore support available to you.</p></div></header>
    <section class="gpa-stack" aria-labelledby="registered-services-title">
        <div class="gpa-section-intro"><h2 id="registered-services-title">My registered services</h2><span>{{ $registrations->count() }} registrations</span></div>
        @forelse ($registrations as $registration)
            <article class="gpa-panel gpa-event">
                <span class="gpa-card-icon" aria-hidden="true">@include('partials.admin.icon', ['name' => 'check'])</span>
                <div><h3>{{ $registration->service->name }}</h3><p>Registered {{ $registration->created_at->format('j M Y') }}</p></div>
                <a class="gpa-button gpa-button-outline" href="{{ route('gpa.service-registration.create', $registration->service) }}">View registration →</a>
            </article>
        @empty
            <div class="programs-empty gpa-catalog-empty"><span class="gpa-card-icon" aria-hidden="true">@include('partials.admin.icon', ['name' => 'grid'])</span><h3>No service registrations yet</h3><p>Explore the services below and choose the support you need.</p></div>
        @endforelse
    </section>
    <section class="gpa-stack" aria-labelledby="available-services-title">
        <div class="gpa-section-intro"><h2 id="available-services-title">Available services</h2><span>{{ $services->count() }} available</span></div>
        <div class="gpa-grid gpa-grid-two">
            @forelse ($services as $service)
                <article class="gpa-panel gpa-stack member-programme-card">
                    <span class="gpa-card-icon" aria-hidden="true">@include('partials.admin.icon', ['name' => 'grid'])</span>
                    <p class="gpa-eyebrow">{{ $service->category_name }}</p><h3>{{ $service->name }}</h3>
                    @if ($service->description)<p>{{ $service->description }}</p>@endif
                    <a class="gpa-button {{ $registeredIds->contains($service->id) ? 'gpa-button-outline' : 'gpa-button-gold' }}" href="{{ route('gpa.service-registration.create', $service->id) }}">{{ $registeredIds->contains($service->id) ? 'View registration' : 'Sign up for service' }} →</a>
                </article>
            @empty
                <div class="gpa-panel gpa-stack"><h3>Services coming soon</h3><p>New services will appear here when they are available.</p></div>
            @endforelse
        </div>
    </section>
@endsection
