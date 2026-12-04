@extends('layouts.gpa-dashboard')

@section('title', 'My Programmes | GPA Caribbean')

@section('dashboard-content')
    <header class="gpa-dashboard-heading">
        <div>
            <p class="gpa-eyebrow">Member workspace</p>
            <h1>Programmes</h1>
            <p>Explore upcoming opportunities and look back at previous programmes.</p>
        </div>
        <a class="gpa-button gpa-button-outline" href="{{ route('gpa.programs') }}">Browse all programmes <span aria-hidden="true">→</span></a>
    </header>

    @if ($programsUnavailable)
        <div class="gpa-panel gpa-stack" role="alert">
            <h2>Programmes are temporarily unavailable</h2>
            <p>We couldn’t load the programme list. Please try again in a moment.</p>
            <a class="gpa-button gpa-button-gold" href="{{ route('gpa.account.programs') }}">Try again</a>
        </div>
    @else
        <nav class="gpa-actions" aria-label="Programme sections">
            <a class="gpa-button gpa-button-outline" href="#upcoming-programmes">Upcoming ({{ $programs->count() }})</a>
            <a class="gpa-button gpa-button-outline" href="#previous-programmes">Previous ({{ $previousPrograms->count() }})</a>
        </nav>
        @foreach ([['upcoming', 'Upcoming programmes', $programs], ['previous', 'Previous programmes', $previousPrograms]] as [$period, $heading, $entries])
            <section class="gpa-stack" id="{{ $period }}-programmes" aria-labelledby="{{ $period }}-title">
                <div class="gpa-section-intro">
                    <h2 id="{{ $period }}-title">{{ $heading }}</h2>
                    <span>{{ $entries->count() }} {{ $entries->count() === 1 ? 'programme' : 'programmes' }}</span>
                </div>
                @forelse ($entries as $program)
                    @php($date = date_create_immutable($program['programdate']))
                    <article class="gpa-panel gpa-event">
                        <time datetime="{{ $date->format('Y-m-d') }}"><small>{{ $date->format('M') }}</small><strong>{{ $date->format('j') }}</strong></time>
                        <div>
                            <p class="gpa-eyebrow">{{ $period === 'upcoming' ? 'Upcoming' : 'Previous' }} programme</p>
                            <h3>{{ $program['programname'] ?? 'Programme' }}</h3>
                            <p>{{ $date->format('l, j F Y') }}</p>
                        </div>
                        @if (isset($program['programid']))
                            <a class="gpa-button gpa-button-outline" href="{{ route('gpa.program', $program['programid']) }}">View details <span aria-hidden="true">→</span></a>
                        @endif
                    </article>
                @empty
                    <div class="programs-empty gpa-catalog-empty">
                        <div class="gpa-empty-art" aria-hidden="true">
                            <span class="gpa-empty-orbit"></span>
                            <span class="gpa-empty-main-icon">@include('partials.admin.icon', ['name' => 'education'])</span>
                            <span class="gpa-empty-badge">@include('partials.admin.icon', ['name' => 'plus'])</span>
                        </div>
                        <h3>No {{ $period }} programmes</h3>
                        <p>{{ $period === 'upcoming' ? 'New opportunities will appear here when they are available.' : 'Previous programmes will appear here once their scheduled date has passed.' }}</p>
                        <a class="gpa-button gpa-button-gold" href="{{ route('gpa.programs') }}">Explore programmes</a>
                    </div>
                @endforelse
            </section>
        @endforeach
    @endif
    @if (($undatedPrograms ?? collect())->isNotEmpty())
        <section class="gpa-panel gpa-stack"><h2>Dates to be confirmed</h2>
            @foreach ($undatedPrograms as $program)
                <a class="gpa-text-link" href="{{ route('gpa.program', $program['programid']) }}">{{ $program['programname'] }}</a>
            @endforeach
        </section>
    @endif
    @isset($catalogPrograms)
        @include('partials.member-programme-catalog')
    @endisset
@endsection
