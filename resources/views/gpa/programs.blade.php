@extends('layouts.gpa')

@section('title', 'Our Programs | GPA Caribbean')
@section('description', 'Find opportunities in education, leadership development, entrepreneurship, and community engagement.')

@section('content')
    <section class="gpa-page-hero">
        <div class="gpa-container">
            <p class="gpa-eyebrow">Explore GPA Caribbean</p>
            <h1>Our programs</h1>
            <p>Find opportunities in education, leadership development, entrepreneurship, and community engagement.</p>
        </div>
    </section>

    <section class="gpa-container gpa-section gpa-stack" aria-label="Program catalog">
        @if ($unavailable)
            <p class="gpa-panel">Programs are temporarily unavailable.</p>
        @elseif ($programs === [])
            <p class="gpa-panel">There are no programs to show right now.</p>
        @else
            @foreach ($programs as $program)
                <article class="gpa-panel gpa-program-row">
                    <span class="gpa-card-icon">@include('partials.admin.icon', ['name' => 'education'])</span>
                    <div>
                        <h2>{{ $program['programname'] ?? '' }}</h2>
                        <p>{{ $program['programdescription'] ?? '' }}</p>
                    </div>
                    @if (isset($program['programid']))
                        <a class="gpa-button gpa-button-blue" href="{{ route('gpa.program', $program['programid']) }}">Learn More</a>
                    @endif
                </article>
            @endforeach
        @endif
    </section>
@endsection
