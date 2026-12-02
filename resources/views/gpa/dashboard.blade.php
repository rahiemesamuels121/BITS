@extends('layouts.gpa-dashboard')

@section('title', 'Dashboard | GPA Caribbean')

@section('dashboard-content')
    @inject('member', 'App\Services\Auth\GpaSession')
    @php($name = $member->current()['name'])
    <header class="gpa-dashboard-heading">
        <div>
            <p class="gpa-eyebrow">Personal Dashboard</p>
            <h1>Dashboard</h1>
            <p>Manage your programs and upcoming activities.</p>
        </div>
        <div class="gpa-actions">
            <input class="gpa-dashboard-search" aria-label="Search" type="search" placeholder="Search..." disabled>
            <button type="button" class="gpa-icon-button" aria-label="Notifications" disabled>@include('partials.admin.icon', ['name' => 'bell'])</button>
            <span class="gpa-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($name, 0, 1)) }}</span>
        </div>
    </header>

    <section class="gpa-panel gpa-tint-blue gpa-section-intro">
        <div>
            <p class="gpa-eyebrow">Welcome Back</p>
            <h2>Hello, {{ $name }}</h2>
            <p>You currently have <strong>{{ $programs->count() }} upcoming programmes</strong> available on your dashboard.</p>
        </div>
        <a class="gpa-button gpa-button-gold" href="{{ route('gpa.programs') }}">Browse Programs <span aria-hidden="true">→</span></a>
    </section>

    <section class="gpa-stack" aria-labelledby="gpa-opportunities">
        <div class="gpa-section-intro">
            <div>
                <p class="gpa-eyebrow">Quick Access</p>
                <h2 id="gpa-opportunities">Explore Opportunities</h2>
            </div>
            <a class="gpa-text-link" href="{{ route('gpa.programs') }}">View All <span aria-hidden="true">→</span></a>
        </div>
        <div class="gpa-grid gpa-grid-three">
            <a class="gpa-panel gpa-pathway gpa-tint-blue" href="{{ route('gpa.travel.progress') }}">
                <span class="gpa-card-icon">@include('partials.admin.icon', ['name' => 'airplane'])</span>
                <small>International Experience</small>
                <h3>Work &amp; Travel</h3>
                <p>Track your Work &amp; Travel application and see your current stage.</p>
            </a>
            <a class="gpa-panel gpa-pathway gpa-tint-gold" href="{{ route('gpa.programs') }}">
                <span class="gpa-card-icon">@include('partials.admin.icon', ['name' => 'education'])</span>
                <small>Learn &amp; Develop</small>
                <h3>Education Programs</h3>
                <p>Access training and academic development opportunities.</p>
            </a>
            <a class="gpa-panel gpa-pathway" href="{{ route('gpa.about') }}">
                <span class="gpa-card-icon">@include('partials.admin.icon', ['name' => 'users'])</span>
                <small>Build Confidence</small>
                <h3>Leadership Opportunities</h3>
                <p>Strengthen leadership, communication and professional skills.</p>
            </a>
        </div>
    </section>

    <section class="gpa-grid gpa-dashboard-stats" aria-label="Dashboard statistics">
        @foreach ([
            ['Active', $programs->count(), 'Upcoming Programs'],
            ['Completed', 2, 'Completed Programs'],
            ['Earned', 2, 'Certificates'],
            ['Progress', '68%', 'Profile Completion'],
        ] as [$label, $value, $title])
            <article class="gpa-panel">
                <small>{{ $label }}</small>
                <strong>{{ $value }}</strong>
                <span>{{ $title }}</span>
            </article>
        @endforeach
    </section>

    <section class="gpa-panel gpa-stack" aria-labelledby="gpa-events">
        <div class="gpa-section-intro">
            <div>
                <p class="gpa-eyebrow">Upcoming Schedule</p>
                <h2 id="gpa-events">Upcoming Events</h2>
            </div>
            <div class="gpa-actions">
                <span>{{ $programs->count() }} Events</span>
                <a class="gpa-text-link" href="{{ route('gpa.programs') }}">View Programs <span aria-hidden="true">→</span></a>
            </div>
        </div>
        @forelse ($programs as $program)
            @php($date = date_create_immutable($program['programdate']))
            <article class="gpa-event">
                @if ($date)
                    <time datetime="{{ $date->format(DATE_ATOM) }}"><small>{{ $date->format('M') }}</small><strong>{{ $date->format('j') }}</strong></time>
                @endif
                <div>
                    <small>Upcoming Program</small>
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
            <div>
                <h3>No Upcoming Events</h3>
                <p>There are currently no upcoming programs on your schedule.</p>
                <a class="gpa-button gpa-button-outline" href="{{ route('gpa.programs') }}">Explore Programs</a>
            </div>
        @endforelse
    </section>

    <div class="gpa-grid gpa-grid-two">
        <section class="gpa-panel gpa-stack">
            <div><p class="gpa-eyebrow">Frequently Used</p><h2>Quick Actions</h2></div>
            <div class="gpa-quick-actions">
                <a href="{{ route('gpa.travel.progress') }}"><strong>Work &amp; Travel</strong><small>View application</small></a>
                <a href="{{ route('gpa.programs') }}"><strong>Programs</strong><small>Browse opportunities</small></a>
                <a href="{{ route('gpa.about') }}"><strong>Leadership</strong><small>Explore development</small></a>
                <a href="{{ route('gpa.contact') }}"><strong>Contact GPA</strong><small>Get assistance</small></a>
            </div>
        </section>
        <section class="gpa-panel gpa-stack">
            <div><p class="gpa-eyebrow">Your Activity</p><h2>Past Events</h2></div>
            <article class="gpa-history-item"><h3>Drone Mapping Essentials</h3><p>Completed June 18, 2026</p></article>
            <article class="gpa-history-item"><h3>UAV Regulations</h3><p>Completed May 30, 2026</p></article>
        </section>
    </div>
@endsection
