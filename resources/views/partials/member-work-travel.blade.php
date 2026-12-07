<section class="member-travel-section" aria-labelledby="member-travel-title">
    <div class="gpa-section-intro">
        <div><p class="gpa-eyebrow">MEMBER APPLICATIONS</p><h2 id="member-travel-title">{{ $travelSectionHeading ?? 'My Work & Travel' }}</h2><p>Your registrations, application details and next steps.</p></div>
        <span class="gpa-status-badge">{{ $workTravelApplications->count() }} {{ \Illuminate\Support\Str::plural('application', $workTravelApplications->count()) }}</span>
    </div>
    @foreach ($workTravelApplications as $travelApplication)
        @php
            $travelProgram = $travelApplication->workAndTravelProgram;
            $currentSeason = $travelApplication->year === (int) config('gpa.application_year');
        @endphp
        <article class="gpa-panel member-travel-card">
            <header class="member-travel-heading">
                <span class="member-travel-icon" aria-hidden="true">@include('partials.admin.icon', ['name' => 'airplane'])</span>
                <div><p class="gpa-eyebrow">Application #{{ $travelApplication->id }}</p><h3>{{ $travelProgram->name }}</h3></div>
                <span class="gpa-status-badge">{{ $travelApplication->status->name }}</span>
            </header>
            <dl class="member-travel-facts">
                <div><dt>Season</dt><dd>{{ $travelApplication->year }}</dd></div>
                <div><dt>Start date</dt><dd>{{ $travelProgram->starts_at?->format('j F Y') ?? 'To be confirmed' }}</dd></div>
                <div><dt>Duration</dt><dd>{{ $travelProgram->durationLabel() }}</dd></div>
                <div><dt>Application status</dt><dd>{{ $travelApplication->status->name }}</dd></div>
            </dl>
            @if ($travelApplication->isSubmitted())
                <p>Application submitted. {{ $travelApplication->confirmed_at ? 'Your registration has been confirmed by GPA.' : 'Your application is awaiting admin confirmation.' }} Review your submitted details and follow its progress.</p>
            @else
                <p>You’re registered. Complete your application, including your personal details, acknowledgements and payment receipt.</p>
            @endif
            @include('partials.application-status-journey', ['journeyApplication' => $travelApplication])
            <div class="gpa-actions">
                <a class="gpa-button gpa-button-gold" href="{{ route('gpa.travel.documents', $travelApplication) }}">My documents →</a>
                @if ($currentSeason)
                    <a class="gpa-button gpa-button-outline" href="{{ route('gpa.account.travel-application') }}">{{ $travelApplication->isSubmitted() ? 'View application' : 'Complete application form' }} <span aria-hidden="true">→</span></a>
                    @if ($travelApplication->isSubmitted())<a class="gpa-button gpa-button-outline" href="{{ route('gpa.travel.progress') }}">Track progress</a>@endif
                @endif
            </div>
            @if (! $currentSeason)<p class="member-travel-archive">Previous season</p>@endif
        </article>
    @endforeach
    @if (! $workTravelApplication)
        <article class="gpa-panel member-travel-card member-travel-invite">
            <header class="member-travel-heading"><span class="member-travel-icon" aria-hidden="true">@include('partials.admin.icon', ['name' => 'airplane'])</span><div><p class="gpa-eyebrow">Your next opportunity</p><h3>{{ $workTravelProgram?->name ?? 'Work & Travel '.config('gpa.application_year') }}</h3></div><span class="gpa-status-badge">Registration open</span></header>
            <p>{{ $workTravelProgram?->starts_at?->format('j F Y') ?? 'Start date to be confirmed' }} · {{ $workTravelProgram?->durationLabel() ?? 'Duration to be confirmed' }}</p>
            <p>Register to see your Work &amp; Travel application here and complete the form in your member workspace.</p>
            <form method="post" action="{{ route('gpa.travel.register') }}">@csrf<button class="gpa-button gpa-button-gold" type="submit">Register for Work &amp; Travel →</button></form>
        </article>
    @endif
</section>
