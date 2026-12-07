@extends('layouts.gpa')
@section('title', $service->name.' | GPA Caribbean')
@section('content')
    <section class="gpa-page-hero"><div class="gpa-container"><p class="gpa-eyebrow">Our services</p><h1>{{ $service->name }}</h1><p>Explore the support available through GPA Caribbean.</p></div></section>
    <section class="gpa-container gpa-section" aria-labelledby="service-overview-title">
        <article class="gpa-panel gpa-stack">
            <span class="gpa-card-icon" aria-hidden="true">@include('partials.admin.icon', ['name' => 'grid'])</span>
            <h2 id="service-overview-title">About this service</h2>
            @if ($service->description)<p>{{ $service->description }}</p>@endif
            <div class="gpa-actions">
                <a class="gpa-button gpa-button-gold" href="{{ route('gpa.service-registration.create', $service) }}">Sign up for this service →</a>
                <a class="gpa-text-link" href="{{ route('gpa.services') }}">Browse all services</a>
            </div>
        </article>
    </section>
@endsection
