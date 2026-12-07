@extends('layouts.gpa-dashboard')

@section('title', 'Dashboard | GPA Caribbean')

@section('dashboard-content')
    @inject('member', 'App\Services\Auth\GpaSession')
    @php($name = $member->current()['name'])
    <section class="member-welcome" aria-labelledby="member-welcome-title">
        <div class="member-welcome-copy">
            <p class="member-welcome-label"><span aria-hidden="true"></span> Made for your ambitions</p>
            <h1 id="member-welcome-title">Hello, {{ $name }}</h1>
            @isset($catalogPrograms)
                <p>Explore <strong>{{ $catalogPrograms->count() }} available programmes</strong> and manage your member account.</p>
            @else
                <p>You currently have <strong>{{ $programs->count() }} upcoming programmes</strong> available on your dashboard.</p>
            @endisset
            <a class="gpa-button gpa-button-gold" href="{{ route('gpa.account.programs') }}">Browse Programmes <span aria-hidden="true">→</span></a>
        </div>
        <div class="member-welcome-art" aria-hidden="true">
            <div class="member-orbit member-orbit-outer"></div>
            <div class="member-orbit member-orbit-inner"></div>
            <div class="member-destination"><span>GPA CARIBBEAN</span><strong>Explore.<br>Experience.<br>Become.</strong><small>YOUR WORLD OF POSSIBILITIES</small></div>
            <span class="member-flight-icon">@include('partials.admin.icon', ['name' => 'airplane'])</span>
            <span class="member-orbit-point"></span>
        </div>
    </section>

    @if ($programsUnavailable)
        <div class="gpa-error" role="alert">Programmes are temporarily unavailable. Please refresh to try again.</div>
    @endif

    @include('partials.member-work-travel-summary')
    @include('partials.member-analytics')

    <section class="gpa-panel gpa-stack member-schedule" aria-labelledby="gpa-events">
        <div class="gpa-section-intro">
            <div>
                <p class="gpa-eyebrow">Upcoming Schedule</p>
                <h2 id="gpa-events">Upcoming Events</h2>
            </div>
            <div class="gpa-actions">
                <span>{{ $programs->count() }} Events</span>
                <a class="gpa-text-link" href="{{ route('gpa.account.programs') }}">View Programmes <span aria-hidden="true">→</span></a>
            </div>
        </div>
        @forelse ($programs as $program)
            @php($date = date_create_immutable($program['programdate']))
            <article class="gpa-event">
                @if ($date)
                    <time datetime="{{ $date->format(DATE_ATOM) }}"><small>{{ $date->format('M') }}</small><strong>{{ $date->format('j') }}</strong></time>
                @endif
                <div>
                    <small>Upcoming Programme</small>
                    <h3>{{ $program['programname'] ?? '' }}</h3>
                    @if ($date)
                        <p>{{ $date->format('h:i A') }} · {{ $date->format('l, F d') }}</p>
                    @endif
                </div>
                @if (isset($program['programid']))
                    <a class="gpa-button gpa-button-outline" href="{{ route('gpa.program', $program['programid']) }}">View <span aria-hidden="true">→</span></a>
                @endif
            </article>
        @empty
            <div class="member-schedule-empty">
                <span class="member-empty-icon" aria-hidden="true">@include('partials.admin.icon', ['name' => 'bell'])</span>
                <h3>No Upcoming Events</h3>
                <p>There are currently no upcoming programmes on your schedule.</p>
                <a class="gpa-button gpa-button-outline" href="{{ route('gpa.account.programs') }}">Explore Programmes</a>
            </div>
        @endforelse
    </section>

    <section class="gpa-panel gpa-stack member-shortcuts">
            <div><p class="gpa-eyebrow">At your fingertips</p><h2>Quick Actions</h2></div>
            <div class="gpa-quick-actions">
                <a href="{{ route('gpa.travel.progress') }}"><span class="member-shortcut-icon" aria-hidden="true">@include('partials.admin.icon', ['name' => 'airplane'])</span><strong>Work &amp; Travel</strong><small>View application →</small></a>
                <a href="{{ route('gpa.account.programs') }}"><span class="member-shortcut-icon" aria-hidden="true">@include('partials.admin.icon', ['name' => 'education'])</span><strong>Programmes</strong><small>Browse opportunities →</small></a>
                <a href="{{ route('gpa.account.services') }}"><span class="member-shortcut-icon" aria-hidden="true">@include('partials.admin.icon', ['name' => 'grid'])</span><strong>Services</strong><small>Manage registrations →</small></a>
                <a href="{{ route('gpa.about') }}"><span class="member-shortcut-icon" aria-hidden="true">@include('partials.admin.icon', ['name' => 'target'])</span><strong>Leadership</strong><small>Explore development →</small></a>
                <a href="{{ route('gpa.contact') }}"><span class="member-shortcut-icon" aria-hidden="true">@include('partials.admin.icon', ['name' => 'mail'])</span><strong>Contact GPA</strong><small>Get assistance →</small></a>
            </div>
    </section>
    @isset($catalogPrograms)
        @include('partials.member-programme-catalog')
    @endisset
@endsection
