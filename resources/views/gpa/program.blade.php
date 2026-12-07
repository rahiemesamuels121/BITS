@extends('layouts.gpa')

@section('title', 'Program Details | GPA Caribbean')

@section('content')
    @if ($program === null)
        <section class="gpa-container gpa-section">
            <div class="gpa-panel">
                <h1>Program Not Found</h1>
                <p>The requested program could not be found.</p>
            </div>
        </section>
    @else
        <section class="gpa-page-hero">
            <div class="gpa-container">
                <p class="gpa-eyebrow">Our Programmes</p>
                <h1>{{ $program['programname'] }}</h1>
            </div>
        </section>

        <section class="gpa-container gpa-section" aria-labelledby="program-overview-title">
            <article class="gpa-panel gpa-program-details">
                <h2 id="program-overview-title">About This Program</h2>
                <p>{{ $program['programdescription'] ?? '' }}</p>
                <dl class="gpa-description-list"><div><dt>Duration</dt><dd>{{ $program['durationlabel'] }}</dd></div></dl>
                <div class="gpa-actions">
                    @php($date = !empty($program['programdate']) ? date_create_immutable($program['programdate']) : null)
                    @if ($date)
                        <time datetime="{{ $date->format('Y-m-d') }}">Start date: {{ $date->format('l, F d, Y') }}</time>
                    @endif
                    <a class="gpa-button gpa-button-gold" href="{{ route('gpa.program-registration.create', ['program' => $programId]) }}">{{ $registration ? 'View your application' : 'Sign up for this programme' }}</a>
                </div>
            </article>
        </section>


    @endif
@endsection
