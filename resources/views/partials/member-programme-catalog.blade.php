<section class="gpa-stack member-catalog" aria-labelledby="member-catalog-title">
    <div class="gpa-section-intro">
        <div>
            <p class="gpa-eyebrow">Explore opportunities</p>
            <h2 id="member-catalog-title">Available programmes</h2>
            <p>Browse the programme catalogue. Schedule and enrolment details will appear when available.</p>
        </div>
    </div>
    <div class="gpa-grid gpa-grid-two">
        @forelse ($catalogPrograms as $program)
            <article class="gpa-panel gpa-stack member-programme-card">
                <span class="gpa-card-icon" aria-hidden="true">@include('partials.admin.icon', ['name' => 'education'])</span>
                <p class="gpa-eyebrow">{{ $program->category_name }}</p>
                <h3>{{ $program->name }}</h3>
                @if ($program->description)
                    <p>{{ $program->description }}</p>
                @endif
                <a class="gpa-text-link" href="{{ route('gpa.program', $program->id) }}">View programme <span aria-hidden="true">→</span></a>
            </article>
        @empty
            <div class="gpa-panel gpa-stack member-catalog-empty">
                <span class="gpa-card-icon" aria-hidden="true">@include('partials.admin.icon', ['name' => 'education'])</span>
                <h3>Programmes coming soon</h3>
                <p>New opportunities will appear here when they are available.</p>
            </div>
        @endforelse
    </div>
</section>
