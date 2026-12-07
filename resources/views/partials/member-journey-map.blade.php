@php
    $milestones = [
        'pending_review' => ['In review', 'eye', 'GPA is checking your application. Sit tight!'],
        'registered' => ['Registered', 'check', 'You’re confirmed! GPA will guide your next move.'],
        'awaiting_registration_document' => ['Registration docs', 'ticket', 'Upload your registration documents to keep moving.'],
        'awaiting_program_fee_payment' => ['Programme fee', 'target', 'Get your documents and programme payment ready.'],
        'interview_placement' => ['Job placement', 'users', 'Your next opportunity starts with your interview.'],
        'visa_processing' => ['Visa', 'shield', 'Follow GPA’s guidance to get visa-ready.'],
        'pre_departure' => ['Pre-flight', 'education', 'Almost there! Get your flight details ready.'],
        'ready_to_travel' => ['Ready to fly', 'airplane', 'Bags packed? Your next chapter is calling.'],
    ];
    $currentMilestone = $milestones[$statusJourney['current']?->code ?? ''] ?? null;
@endphp
<section class="application-status-journey member-journey-map" aria-labelledby="status-journey-{{ $journeyApplication->id }}">
    <div class="member-journey-spotlight">
        <span class="member-journey-hero-icon" aria-hidden="true">@include('partials.admin.icon', ['name' => $currentMilestone[1] ?? 'airplane'])</span>
        <div class="member-journey-hero-copy"><p class="gpa-eyebrow">YOUR NEXT MOVE</p><h3 id="status-journey-{{ $journeyApplication->id }}">{{ $statusJourney['current']?->name ?? ($journeyApplication->isSubmitted() ? $journeyApplication->status->name : 'Complete your application form') }}</h3><p>{{ $currentMilestone[2] ?? ($journeyApplication->isSubmitted() ? 'GPA will help you with your next step.' : 'A few details today. A world of possibilities tomorrow.') }}</p></div>
        <div class="member-journey-ring" style="--journey-progress: {{ $statusJourney['percentage'] }}%"><div><strong>{{ $statusJourney['percentage'] }}<span>%</span></strong><small>of the journey</small></div></div>
    </div>
    <div class="member-journey-map-heading"><strong>Your route to take-off</strong><span>{{ $statusJourney['completed'] }} of {{ $statusJourney['total'] }} steps completed</span></div>
    <progress class="sr-only" aria-label="Completed application status steps" max="100" value="{{ $statusJourney['percentage'] }}">{{ $statusJourney['percentage'] }}%</progress>
    <ol class="application-status-steps member-journey-milestones">
        @foreach ($statusJourney['steps'] as $statusStep)
            @php($milestone = $milestones[$statusStep['status']->code] ?? [$statusStep['status']->name, 'target'])
            <li class="application-status-step is-{{ $statusStep['state'] }}" @if ($statusStep['state'] === 'current') aria-current="step" @endif>
                <span class="status-step-number" aria-hidden="true">@include('partials.admin.icon', ['name' => $statusStep['state'] === 'complete' ? 'check' : $milestone[1]])</span>
                <div><small>{{ $statusStep['state'] === 'complete' ? 'Done' : ($statusStep['state'] === 'current' ? 'You are here' : ($statusStep['status']->id === $statusJourney['next']?->id ? 'Next step' : 'Coming up')) }}</small><h4>{{ $milestone[0] }}</h4></div>
            </li>
        @endforeach
    </ol>
    <details class="member-journey-guide"><summary>Step details <span>What happens at each stop?</span></summary><dl>@foreach ($statusJourney['steps'] as $statusStep)<div><dt><span>{{ $loop->iteration }}</span>{{ $statusStep['status']->name }}</dt><dd>{{ $statusStep['status']->description }}</dd></div>@endforeach</dl></details>
</section>
