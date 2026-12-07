@if ($workTravelApplications->isEmpty())
    @include('partials.member-work-travel')
@else
    <section class="member-travel-section" aria-labelledby="member-travel-title">
        <div class="gpa-section-intro"><div><p class="gpa-eyebrow">YOUR NEXT STEP</p><h2 id="member-travel-title">My Work &amp; Travel</h2></div></div>
        @foreach ($workTravelApplications as $travelApplication)
            @php($journey = $travelApplication->statusJourney($workTravelStatuses))
            <article class="gpa-panel member-travel-card member-travel-summary">
                <header class="member-travel-heading"><span class="member-travel-icon" aria-hidden="true">@include('partials.admin.icon', ['name' => 'airplane'])</span><div><p class="gpa-eyebrow">APPLICATION #{{ $travelApplication->id }}</p><h3>{{ $travelApplication->workAndTravelProgram->name }}</h3></div><span class="gpa-status-badge">{{ $journey['completed'] }} of {{ $journey['total'] }} steps completed</span></header>
                <div class="application-status-journey member-travel-summary-journey">
                    <div class="application-status-step is-current member-travel-summary-current" aria-current="step">
                        <span class="status-step-number" aria-hidden="true">{{ $journey['current'] ? $journey['completed'] + 1 : '→' }}</span>
                        <div><small>You are here</small><h4>{{ $journey['current']?->name ?? ($travelApplication->isSubmitted() ? $travelApplication->status->name : 'Complete application form') }}</h4><p>{{ $journey['current']?->description ?? ($travelApplication->isSubmitted() ? 'GPA will advise you on the next step.' : 'Complete your details and submit your application for review.') }}</p></div>
                    </div>
                    <progress aria-label="Completed application status steps" max="100" value="{{ $journey['percentage'] }}">{{ $journey['percentage'] }}%</progress>
                </div>
                <footer class="member-travel-summary-footer"><p><strong>Next step:</strong> {{ $journey['next']?->name ?? 'GPA will advise you on further updates.' }}</p><a class="gpa-button gpa-button-gold" href="{{ route('gpa.account.work-travel') }}">Go to Work &amp; Travel <span aria-hidden="true">→</span></a></footer>
            </article>
        @endforeach
    </section>
@endif
