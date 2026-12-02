@extends('layouts.gpa-dashboard')

@section('title', 'Application Review | GPA Caribbean')

@section('dashboard-content')
    @if ($application === [])
        <section class="gpa-panel">
            <h1>No Application Available</h1>
            <p>We could not find application information to display.</p>
        </section>
    @else
        <header class="gpa-dashboard-heading">
            <div>
                <p class="gpa-eyebrow">Work &amp; Travel 2027</p>
                <h1>Application Review</h1>
                <p>Review the information submitted with your Work &amp; Travel application.</p>
            </div>
            <a class="gpa-button gpa-button-gold" href="{{ route('gpa.travel.download') }}" download>@include('partials.admin.icon', ['name' => 'download']) Export to PDF</a>
        </header>
        <section class="gpa-panel gpa-tint-blue gpa-section-intro">
            <div>
                <p class="gpa-eyebrow">Applicant</p>
                <h2>{{ $name }}</h2>
                <p>Work &amp; Travel Program Application</p>
            </div>
            @if ($sections['Application Processing'][1]['Received Date'] !== '')
                <div>Received <strong>{{ $sections['Application Processing'][1]['Received Date'] }}</strong></div>
            @endif
        </section>

        @foreach ($sections as $title => [$subtitle, $values])
            <section class="gpa-panel">
                <h2>{{ $title }}</h2>
                <p>{{ $subtitle }}</p>
                <dl @class(['gpa-review-grid', 'gpa-tint-blue' => $title === 'Acknowledgements' && $approved])>
                    @foreach ($values as $label => $value)
                        <div @class(['gpa-span' => in_array($label, ['Home Address', 'School Address', 'Address', 'Response'], true)])>
                            <dt>{{ $label }}</dt>
                            <dd>{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>
        @endforeach
        <div class="gpa-actions">
            <a class="gpa-button gpa-button-gold" href="{{ route('gpa.travel.download') }}" download>@include('partials.admin.icon', ['name' => 'download']) Download Application PDF</a>
        </div>
    @endif
@endsection
