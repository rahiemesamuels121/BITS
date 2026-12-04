@extends('layouts.gpa')

@section('title', 'What We Do | GPA Caribbean')
@section('description', 'Research, business strategy, technology and engagement services for Caribbean organisations.')

@section('content')
    <div class="gpa-expertise-page">
        <section class="gpa-page-hero" aria-labelledby="expertise-page-title">
            <div class="gpa-container">
                <p class="gpa-eyebrow">Our expertise</p>
                <h1 id="expertise-page-title">What we do</h1>
                <p>GPA helps Caribbean organisations make better decisions, strengthen performance and grow through research, strategy and technology.</p>
            </div>
        </section>

        <section class="gpa-container gpa-section" aria-labelledby="programme-pathways-title">
            <div class="gpa-section-intro">
                <div>
                    <p class="gpa-eyebrow">Our programmes</p>
                    <h2 id="programme-pathways-title">Two pathways to new possibilities</h2>
                </div>
                <p>Build practical skills through training, or broaden your horizons through youth mobility and travel education.</p>
            </div>
            <div class="gpa-grid gpa-grid-two">
                <a class="gpa-panel gpa-pathway" href="{{ route('gpa.programs') }}">
                    <span class="gpa-card-icon" aria-hidden="true">@include('partials.admin.icon', ['name' => 'education'])</span>
                    <p class="gpa-eyebrow">Learn and develop</p>
                    <h3>Training</h3>
                    <p>Develop practical knowledge, strengthen your skills and prepare for your next academic or professional step.</p>
                    <strong>Explore training <span aria-hidden="true">→</span></strong>
                </a>
                <a class="gpa-panel gpa-pathway gpa-tint-gold" href="{{ route('gpa.travel.information') }}">
                    <span class="gpa-card-icon" aria-hidden="true">@include('partials.admin.icon', ['name' => 'airplane'])</span>
                    <p class="gpa-eyebrow">Explore and experience</p>
                    <h3>Youth Mobility and Travel Education</h3>
                    <p>Discover new cultures, gain international experience and grow through opportunities to learn, work and travel abroad.</p>
                    <strong>Explore youth mobility and travel <span aria-hidden="true">→</span></strong>
                </a>
            </div>
        </section>

        <section class="gpa-container expertise-catalog" id="what-we-do" aria-labelledby="what-we-do-title">
            <div class="expertise-heading">
                <h2 id="what-we-do-title">Our Areas of Expertise</h2>
                <p>Explore an area to see how we can support your organisation.</p>
            </div>
            <div class="expertise-grid">
                @foreach (config('expertise') as $expertise)
                    <details class="expertise-card" data-expertise-card>
                        <summary class="expertise-summary" id="expertise-summary-{{ $loop->iteration }}" aria-controls="expertise-capabilities-{{ $loop->iteration }}" aria-labelledby="expertise-title-{{ $loop->iteration }}" aria-describedby="expertise-description-{{ $loop->iteration }}">
                            <span class="expertise-card-meta">
                                <span class="expertise-icon">@include('partials.admin.icon', ['name' => $expertise['icon']])</span>
                                <span class="expertise-card-index" aria-hidden="true">{{ sprintf('%02d', $loop->iteration) }}</span>
                            </span>
                            <h3 id="expertise-title-{{ $loop->iteration }}">{{ $expertise['title'] }}</h3>
                            <span class="expertise-description" id="expertise-description-{{ $loop->iteration }}">{{ $expertise['description'] }}</span>
                            <span class="expertise-interaction" aria-hidden="true">
                                <span class="expertise-explore">View services</span>
                                <span class="expertise-less">Show Less</span>
                                <span class="expertise-indicator">@include('partials.admin.icon', ['name' => 'plus'])</span>
                            </span>
                        </summary>
                        <div class="expertise-capabilities" id="expertise-capabilities-{{ $loop->iteration }}" role="region" aria-labelledby="expertise-title-{{ $loop->iteration }}">
                            <div class="expertise-capabilities-inner">
                                <p class="expertise-capabilities-label">How we can help</p>
                                <ul role="list">
                                    @foreach ($expertise['capabilities'] as $capability)
                                        <li>
                                            <span>{{ $capability }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </details>
                @endforeach
            </div>

            <div class="gpa-panel expertise-next-step">
                <div>
                    <h2>Practical expertise. Measurable results.</h2>
                    <p>We combine research, professional experience and technology to deliver solutions tailored to your organisation.</p>
                </div>
                <div class="gpa-actions">
                    <a class="gpa-button gpa-button-gold" href="{{ route('gpa.contact') }}">Discuss Your Project <span aria-hidden="true">→</span></a>
                    <a class="gpa-button gpa-button-outline" href="{{ route('login') }}">Client portal</a>
                </div>
            </div>


        </section>
    </div>
@endsection
