@extends('layouts.gpa-dashboard')

@section('title', 'Work & Travel | GPA Caribbean')

@section('dashboard-content')
    @inject('member', 'App\Services\Auth\GpaSession')
    <header class="gpa-dashboard-heading">
        <div>
            <p class="gpa-eyebrow">Work &amp; Travel</p>
            <h1>Application Journey</h1>
            <p>Track your Work &amp; Travel application, review every stage and see what comes next.</p>
        </div>
        @if ($stages->isNotEmpty())
            <strong class="gpa-status-badge">{{ $completed }} of {{ $stages->count() }} Complete</strong>
        @endif
    </header>

    @if ($error !== null)
        <section class="gpa-panel">
            <p class="gpa-eyebrow">Work &amp; Travel</p>
            <h2>Unable to Load Application</h2>
            <p>{{ $error }}</p>
            <a class="gpa-button gpa-button-blue" href="{{ route('gpa.travel.progress') }}">Try Again</a>
        </section>
    @elseif ($stages->isEmpty())
        <section class="gpa-panel">
            <p class="gpa-eyebrow">Work &amp; Travel</p>
            <h2>No Active Application</h2>
            <p>You currently have no active Work &amp; Travel application.</p>
            <p>Start your application to begin your journey and track your progress directly from your dashboard.</p>
            <div class="gpa-actions">
                <a class="gpa-button gpa-button-gold" href="{{ route('gpa.travel.create') }}">Get Started <span aria-hidden="true">→</span></a>
                <a class="gpa-button gpa-button-outline" href="{{ route('gpa.programs') }}">Explore Programs</a>
            </div>
        </section>
    @else
        <section class="gpa-panel gpa-progress-summary">
            <div>
                <p class="gpa-eyebrow">Application</p>
                <h2>Work &amp; Travel</h2>
                <p>Current Stage <strong>{{ $currentStage['stagename'] ?? 'Completed' }}</strong></p>
            </div>
            <div>
                <p id="overall-progress">Overall Progress <strong>{{ $percentage }}%</strong></p>
                <progress aria-labelledby="overall-progress" max="100" value="{{ $percentage }}"></progress>
                <p>{{ $completed }} of {{ $stages->count() }} stages completed</p>
            </div>
            <div class="gpa-stack">
                <span class="gpa-status-badge">{{ $overallStatus }}</span>
                @if (in_array($member->current()['role'], ['-1', '2'], true))
                    <a class="gpa-text-link" href="{{ route('gpa.travel.review') }}">View Application</a>
                @endif
            </div>
        </section>

        @if ($currentStage !== null)
            <section class="gpa-panel gpa-tint-blue gpa-current-stage">
                <span class="gpa-card-icon">{{ $currentStage['displayorder'] ?? '' }}</span>
                <div>
                    <p class="gpa-eyebrow">Current Stage</p>
                    <h2>{{ $currentStage['stagename'] ?? '' }}</h2>
                    <p>{{ ($currentStage['notes'] ?? null) ?: match ($currentStage['statuscode']) {
                        'IN_PROGRESS' => ($currentStage['stagename'] ?? '').' is currently in progress.',
                        'NOT_STARTED' => ($currentStage['stagename'] ?? '').' is the next stage in your application journey.',
                        default => 'Your application is currently at the '.($currentStage['stagename'] ?? '').' stage.',
                    } }}</p>
                </div>
                <span class="gpa-status-badge">{{ $currentStage['statusname'] ?? '' }}</span>
            </section>
        @endif

        <section class="gpa-stack" aria-labelledby="gpa-journey">
            <div class="gpa-section-intro">
                <div>
                    <p class="gpa-eyebrow">Application Progress</p>
                    <h2 id="gpa-journey">Your Work &amp; Travel Journey</h2>
                </div>
                <span class="gpa-status-badge">{{ $stages->count() }} Stages</span>
            </div>
            <ol class="gpa-timeline">
                @foreach ($stages as $stage)
                    @php
                        $status = $stage['statuscode'];
                        $startedAt = !empty($stage['startedat']) ? date_create_immutable($stage['startedat']) : null;
                        $completedAt = !empty($stage['completedat']) ? date_create_immutable($stage['completedat']) : null;
                    @endphp
                    <li>
                        <span @class(['gpa-timeline-number', 'gpa-complete' => $status === 'COMPLETED']) aria-hidden="true">{{ $status === 'COMPLETED' ? '✓' : ($stage['displayorder'] ?? '') }}</span>
                        <article class="gpa-panel">
                            <div class="gpa-section-intro">
                                <div>
                                    <small>Stage {{ $stage['displayorder'] ?? '' }}</small>
                                    @if ($completedAt)
                                        <small>· Completed {{ $completedAt->format('M d, Y') }}</small>
                                    @elseif ($startedAt)
                                        <small>· Started {{ $startedAt->format('M d, Y') }}</small>
                                    @endif
                                    <h3>{{ $stage['stagename'] ?? '' }}</h3>
                                </div>
                                <span @class([
                                    'gpa-status-badge',
                                    'gpa-complete' => $status === 'COMPLETED',
                                    'gpa-tint-blue' => $status === 'IN_PROGRESS',
                                    'gpa-tint-gold' => in_array($status, ['ACTION_REQUIRED', 'REQUIRES_ATTENTION'], true),
                                ])>{{ $stage['statusname'] ?? '' }}</span>
                            </div>
                            <p>{{ config('gpa-application.stage_descriptions.'.$stage['stagecode'], 'Track the progress of your '.($stage['stagename'] ?? '').' stage.') }}</p>
                            <dl class="gpa-description-list">
                                <div>
                                    <dt>Stage Status</dt>
                                    <dd>{{ match ($status) {
                                        'COMPLETED' => 'This stage has been successfully completed.',
                                        'IN_PROGRESS' => 'This stage is currently being processed.',
                                        'ACTION_REQUIRED', 'REQUIRES_ATTENTION' => 'This stage requires your attention before your application can continue.',
                                        default => 'This stage has not started yet.',
                                    } }}</dd>
                                </div>
                                @if (!empty($stage['notes']))
                                    <div><dt>Notes</dt><dd>{{ $stage['notes'] }}</dd></div>
                                @endif
                                @if ($startedAt || $completedAt)
                                    <div>
                                        <dt>Stage Details</dt>
                                        @if ($startedAt)<dd>Started: {{ $startedAt->format('M d, Y \a\t g:i A') }}</dd>@endif
                                        @if ($completedAt)<dd>Completed: {{ $completedAt->format('M d, Y \a\t g:i A') }}</dd>@endif
                                    </div>
                                @endif
                            </dl>
                            @if ($stage['stagecode'] === 'REGISTRATION')
                                <div class="gpa-receipt gpa-field">
                                    <label for="stage-payment-file-{{ $loop->index }}">Select Proof of Payment</label>
                                    <input id="stage-payment-file-{{ $loop->index }}" type="file" accept=".pdf,.jpg,.jpeg,.png" disabled>
                                    <button class="gpa-button gpa-button-outline" type="button" disabled>Upload Proof of Payment</button>
                                </div>
                            @endif
                        </article>
                    </li>
                @endforeach
            </ol>
        </section>
    @endif
@endsection
