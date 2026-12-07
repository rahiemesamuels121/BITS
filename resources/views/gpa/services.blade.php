@extends('layouts.gpa')

@section('title', 'Our Services | GPA Caribbean')
@section('description', 'Explore the services available through GPA Caribbean.')

@section('content')
    <section class="gpa-page-hero" aria-labelledby="services-title">
        <div class="gpa-container">
            <p class="gpa-eyebrow">Explore GPA Caribbean</p>
            <h1 id="services-title">Our services</h1>
            <p>Discover the services available through GPA Caribbean.</p>
        </div>
    </section>

    <section class="gpa-container gpa-section" aria-label="Service catalog">
        @if ($services->isEmpty())
            <div class="programs-empty gpa-catalog-empty">
                <div class="gpa-empty-art" aria-hidden="true">
                    <span class="gpa-empty-orbit"></span>
                    <span class="gpa-empty-main-icon">@include('partials.admin.icon', ['name' => 'grid'])</span>
                    <span class="gpa-empty-badge">@include('partials.admin.icon', ['name' => 'plus'])</span>
                </div>
                <span class="gpa-empty-label">Something good is on the way</span>
                <h2>Services coming soon</h2>
                <p>There are no services to show right now. We’re getting things ready. Check back soon or speak with our team about what you need.</p>
                <div class="gpa-empty-actions">
                    <a class="gpa-button gpa-button-gold" href="{{ route('gpa.contact') }}">@include('partials.admin.icon', ['name' => 'mail']) Contact us for more information</a>
                    <a class="gpa-button gpa-button-outline" href="{{ route('gpa.programs') }}">Explore programmes @include('partials.admin.icon', ['name' => 'arrow'])</a>
                </div>
            </div>
        @else
            <div class="gpa-section-intro">
                <h2>Explore our services</h2>
                <p>{{ $services->count() }} {{ $services->count() === 1 ? 'service' : 'services' }} available</p>
            </div>
            <div class="gpa-grid gpa-grid-three">
                @foreach ($services as $service)
                    <article class="gpa-panel gpa-stack" aria-labelledby="service-title-{{ $service->id }}">
                        <span class="gpa-card-icon" aria-hidden="true">@include('partials.admin.icon', ['name' => 'education'])</span>
                        <p class="gpa-eyebrow">{{ $service->category_name }}</p>
                        <h3 id="service-title-{{ $service->id }}"><a href="{{ route('gpa.service', $service->id) }}">{{ $service->name }}</a></h3>
                        @if ($service->description)
                            <p>{{ $service->description }}</p>
                        @endif
                        <a class="gpa-button gpa-button-gold" href="{{ route('gpa.service-registration.create', $service->id) }}">Sign up for this service →</a>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
@endsection
