@if (! $programsUnavailable)
    @php
        $hasCatalogue = isset($catalogPrograms);
        $scheduleRecorded = ($hasSchedule ?? false) || ! $hasCatalogue;
        $programmeTotal = $hasCatalogue ? $catalogPrograms->count() : $programs->count() + $previousPrograms->count();
        $categoryGroups = $hasCatalogue ? $catalogPrograms->groupBy('category_name')->sortKeys() : collect();
        $categorySegments = [];
        foreach ($categoryGroups as $categoryName => $categoryProgrammes) {
            $categorySegments[] = ['label' => $categoryName, 'count' => $categoryProgrammes->count(), 'tone' => 'published'];
        }
        $nextProgramme = $programs->first();
        $analyticsCards = [
            ['education', $hasCatalogue ? 'Available programmes' : 'Programme feed total', number_format($programmeTotal), 'Explore the opportunities available to members.'],
            ['activity', 'Upcoming programmes', $scheduleRecorded ? number_format($programs->count()) : 'Not recorded', $scheduleRecorded ? 'Your registered programmes scheduled for today or later.' : 'Schedule dates have not been recorded in the catalogue.'],
            ['check', 'Previous programmes', $scheduleRecorded ? number_format($previousPrograms->count()) : 'Not recorded', $scheduleRecorded ? 'Your registered programmes past their scheduled date.' : 'Programme history needs schedule dates.'],
            [$hasCatalogue ? 'grid' : 'bell', $hasCatalogue ? 'Programme categories' : 'Next programme', $hasCatalogue ? number_format($categoryGroups->count()) : ($nextProgramme ? date_create_immutable($nextProgramme['programdate'])->format('j M Y') : 'None scheduled'), $hasCatalogue ? 'Categories represented in the current catalogue.' : ($nextProgramme['programname'] ?? 'Check back for new opportunities.')],
        ];
    @endphp
    <section class="gpa-stack member-analytics" aria-labelledby="member-analytics-title">
        <div class="gpa-section-intro">
            <div>
                <p class="gpa-eyebrow">Programme insights</p>
                <h2 id="member-analytics-title">Your analytics overview</h2>
                <p>{{ $hasCatalogue ? 'Live catalogue totals and the opportunities available across each category.' : 'Live programme feed totals and a breakdown by scheduled date.' }}</p>
            </div>
        </div>
        <div class="member-analytics-stats">
            @foreach ($analyticsCards as [$icon, $label, $value, $description])
                <article class="admin-card member-analytics-stat">
                    <div><span>{{ $label }}</span><span class="member-analytics-icon" aria-hidden="true">@include('partials.admin.icon', ['name' => $icon])</span></div>
                    @if ($value === 'Not recorded')
                        <strong class="member-stat-pending">—</strong>
                        <span class="member-data-status">Not recorded</span>
                    @else
                        <strong>{{ $value }}</strong>
                    @endif
                    <p>{{ $description }}</p>
                </article>
            @endforeach
        </div>
        <div class="member-analytics-charts">
            @if ($hasCatalogue)
                @include('partials.admin.status-chart', [
                    'chartId' => 'member-category-breakdown', 'chartTitle' => 'Programmes by category',
                    'chartCaption' => 'Number and percentage of available programmes in each category.', 'chartType' => 'bar',
                    'chartNote' => 'Catalogue availability, independent of enrolment or attendance.',
                    'emptyMessage' => 'No programme data yet. Category analytics will appear when programmes are added.',
                    'segments' => $categorySegments,
                ])
                <section class="admin-card member-analytics-note">
                    <span class="gpa-card-icon" aria-hidden="true">@include('partials.admin.icon', ['name' => 'activity'])</span>
                    <h3>Find your next opportunity</h3>
                    <p>Explore training and travel education opportunities that match your goals. Visit your programmes page to see what is available.</p>
                    <a class="gpa-button gpa-button-outline" href="{{ route('gpa.account.programs') }}">Explore programmes <span aria-hidden="true">→</span></a>
                </section>
            @else
                @include('partials.admin.status-chart', [
                    'chartId' => 'member-schedule-breakdown', 'chartTitle' => 'Programme schedule breakdown',
                    'chartCaption' => 'Upcoming and previous programmes in the current feed.', 'chartType' => 'donut',
                    'chartNote' => 'Based on scheduled dates, not personal enrolment or completion.',
                    'emptyMessage' => 'No dated programmes yet. Schedule analytics will appear when dates are available.',
                    'segments' => [
                        ['label' => 'Upcoming', 'count' => $programs->count(), 'tone' => 'published', 'href' => route('gpa.account.programs').'#upcoming-programmes'],
                        ['label' => 'Previous', 'count' => $previousPrograms->count(), 'tone' => 'inactive', 'href' => route('gpa.account.programs').'#previous-programmes'],
                    ],
                ])
            @endif
        </div>
    </section>
@endif
