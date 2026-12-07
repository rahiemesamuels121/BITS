@extends('layouts.gpa-dashboard')
@section('title', 'Work & Travel | GPA Caribbean')
@section('dashboard-content')
    <header class="gpa-dashboard-heading"><div><p class="gpa-eyebrow">Work &amp; Travel</p><h1>Application Journey</h1><p>See your current application status and what comes next.</p></div></header>
    @if ($application)
        <section class="gpa-panel gpa-stack">
            @include('partials.application-status-journey', ['journeyApplication' => $application])
            <div class="gpa-actions">
                <a class="gpa-button gpa-button-gold" href="{{ route('gpa.account.travel-application') }}">{{ $application->isSubmitted() ? 'View Application' : 'Complete application form' }}</a>
                <a class="gpa-button gpa-button-outline" href="{{ route('gpa.contact') }}">Contact GPA</a>
            </div>
        </section>
    @else
        <section class="gpa-panel gpa-stack"><h2>No Active Application</h2><p>Register for Work &amp; Travel to start your application and follow your progress here.</p><a class="gpa-button gpa-button-gold" href="{{ route('gpa.account.work-travel') }}">My Work &amp; Travel →</a></section>
    @endif
@endsection
