@php($statusJourney = $journeyApplication->statusJourney($workTravelStatuses))
@if (request()->routeIs('gpa.*'))
    @include('partials.member-journey-map')
@else
<section class="application-status-journey" aria-labelledby="status-journey-{{ $journeyApplication->id }}">
    <div class="status-journey-heading"><div><p class="gpa-eyebrow">Journey progress</p><h3 id="status-journey-{{ $journeyApplication->id }}">{{ $statusJourney['current']?->name ?? ($journeyApplication->isSubmitted() ? $journeyApplication->status->name : 'Complete your application form') }}</h3></div><span>{{ $statusJourney['completed'] }} of {{ $statusJourney['total'] }} steps completed</span></div>
    <p class="status-journey-guidance">{{ $statusJourney['current']?->description ?? ($journeyApplication->isSubmitted() ? 'GPA will advise you on the next step for your application.' : 'Submit your application form to begin the review process. Your registration has not yet been confirmed by an administrator.') }}</p>
    <progress aria-label="Completed application status steps" max="100" value="{{ $statusJourney['percentage'] }}">{{ $statusJourney['percentage'] }}%</progress>
    <ol class="application-status-steps">
        @foreach ($statusJourney['steps'] as $statusStep)
            <li class="application-status-step is-{{ $statusStep['state'] }}" @if($statusStep['state'] === 'current') aria-current="step" @endif>
                <span class="status-step-number" aria-hidden="true">@if($statusStep['state'] === 'complete')@include('partials.admin.icon', ['name' => 'check'])@else{{ $loop->iteration }}@endif</span>
                <div><small>{{ $statusStep['state'] === 'complete' ? 'Completed' : ($statusStep['state'] === 'current' ? 'You are here' : ($statusStep['status']->id === $statusJourney['next']?->id ? 'Next step' : 'Upcoming')) }}</small><h4>{{ $statusStep['status']->name }}</h4><p>{{ $statusStep['status']->description }}</p></div>
            </li>
        @endforeach
    </ol>
    <div class="status-journey-next"><strong>Next:</strong> {{ $statusJourney['next']?->name ?? 'GPA will advise you when there is a further update.' }}</div>
</section>
@endif
