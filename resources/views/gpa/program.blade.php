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
        @inject('memberSession', 'App\Services\Auth\GpaSession')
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
                <div class="gpa-actions">
                    @php($date = !empty($program['programdate']) ? date_create_immutable($program['programdate']) : null)
                    @if ($date)
                        <time datetime="{{ $date->format('Y-m-d') }}">{{ $date->format('l, F d, Y') }}</time>
                    @endif
                    <a class="gpa-button gpa-button-gold" href="{{ route('gpa.program-registration.create', ['program' => $programId]) }}" @if (!$memberSession->current()) data-gpa-registration-link @endif>Register for This Program</a>
                </div>
            </article>
        </section>

        @unless ($memberSession->current())
            <dialog class="gpa-dialog gpa-panel" data-gpa-registration-dialog aria-labelledby="gpa-login-required">
                <h2 id="gpa-login-required">Login Required</h2>
                <p>You must be logged in to continue.</p>
                <form method="dialog" class="gpa-actions">
                    <a class="gpa-button gpa-button-gold" href="{{ route('gpa.program-registration.create', ['program' => $programId]) }}">Login</a>
                    <button type="submit" class="gpa-button gpa-button-outline">Cancel</button>
                </form>
            </dialog>
        @endunless
    @endif
@endsection
