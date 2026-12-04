@extends('layouts.gpa')

@section('title', 'Our Programmes | GPA Caribbean')
@section('description', 'Explore the programmes available through GPA Caribbean.')

@section('content')
    <div class="gpa-programs-page">
        <section class="gpa-page-hero programs-hero" aria-labelledby="programs-title">
            <div class="gpa-container">
                <p class="gpa-eyebrow">Explore GPA Caribbean</p>
                <h1 id="programs-title">Our programmes</h1>
                <p>Discover the programmes available through GPA Caribbean.</p>
            </div>
        </section>

        <section class="gpa-container programs-catalog" aria-label="Program catalog">
            <form class="gpa-program-filters" method="get" action="{{ route('gpa.programs') }}" role="search" aria-label="Search programmes">
                <div class="gpa-field program-search-control">
                    <label for="program-search">Search programmes</label>
                    <div class="program-search-input">
                        <span aria-hidden="true">@include('partials.admin.icon', ['name' => 'search'])</span>
                        <input id="program-search" name="q" type="search" value="{{ $search }}" placeholder="What would you like to explore?" maxlength="200">
                    </div>
                </div>
                <div class="gpa-field program-type-control">
                    <label for="program-type">Program type</label>
                    <select id="program-type" name="type">
                        <option value="">All program types</option>
                        @foreach ($programTypes as $programType)
                            <option value="{{ $programType->id }}" @selected((string) $selectedType === (string) $programType->id)>{{ $programType->name }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="gpa-button gpa-button-gold program-search-submit" type="submit">Search <span aria-hidden="true">@include('partials.admin.icon', ['name' => 'arrow'])</span></button>
            </form>

            @if ($errors->any())
                <ul class="gpa-error" role="alert">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif

            <div class="programs-results-heading">
                <div>
                    <h2>Explore our programmes</h2>
                    <p>{{ $programs->count() }} {{ $programs->count() === 1 ? 'program' : 'programmes' }} available</p>
                </div>
                <a class="programs-reset" href="{{ route('gpa.programs') }}"><span aria-hidden="true">@include('partials.admin.icon', ['name' => 'close'])</span>Clear filters</a>
            </div>

            @if ($programs->isEmpty())
                <div class="programs-empty gpa-catalog-empty" @if ($hasFilters) role="status" @endif>
                    <div class="gpa-empty-art" aria-hidden="true">
                        <span class="gpa-empty-orbit"></span>
                        <span class="gpa-empty-main-icon">@include('partials.admin.icon', ['name' => $hasFilters ? 'search' : 'education'])</span>
                        <span class="gpa-empty-badge">@include('partials.admin.icon', ['name' => $hasFilters ? 'close' : 'plus'])</span>
                    </div>
                    <span class="gpa-empty-label">{{ $hasFilters ? 'A fresh search, a new possibility' : 'Your next opportunity is on its way' }}</span>
                    @if ($hasFilters)
                        <h2>No matching programmes</h2>
                        <p>Try another search or program type, or clear the filters to see all programmes.</p>
                        <a class="gpa-button gpa-button-outline" href="{{ route('gpa.programs') }}">View all programmes <span aria-hidden="true">→</span></a>
                    @else
                        <h2>Programmes coming soon</h2>
                        <p>There are no programmes to show right now. Please check back for updates.</p>
                        <a class="gpa-button gpa-button-outline" href="{{ route('gpa.contact') }}">Contact us for more information <span aria-hidden="true">→</span></a>
                    @endif
                </div>
            @else
                <div class="gpa-grid gpa-grid-three programs-results-grid">
                    @foreach ($programs as $program)
                        <article class="gpa-panel program-catalog-card" aria-labelledby="program-title-{{ $program->id }}">
                            <div class="program-card-meta">
                                <span class="program-card-icon" aria-hidden="true">@include('partials.admin.icon', ['name' => 'education'])</span>
                                <p class="program-category">{{ $program->category_name }}</p>
                            </div>
                            <h3 id="program-title-{{ $program->id }}">{{ $program->name }}</h3>
                            <a class="gpa-text-link" href="{{ route('gpa.program', $program->id) }}">View programme →</a>
                            @if ($program->description)
                                <p class="program-card-description">{{ $program->description }}</p>
                            @endif
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
