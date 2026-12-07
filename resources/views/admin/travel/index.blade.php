@extends('layouts.admin')
@section('title', 'Work & Travel Applications — GPA')
@section('content')
    <div class="admin-page-heading"><div><p class="admin-eyebrow">MEMBER APPLICATIONS</p><h1>Work &amp; Travel</h1><p>Review submissions and update application progress.</p></div></div>
    <div class="admin-card admin-table-scroll">
        <table class="admin-table"><thead><tr><th>Applicant</th><th>Season</th><th>Status</th><th>Registered</th><th>Submitted</th><th>Confirmation</th><th>Review</th></tr></thead><tbody>
            @forelse ($applications as $application)
                <tr><td>{{ $application->user?->name ?? 'Removed account' }}</td><td>{{ $application->year }}</td><td>{{ $application->status?->name ?? 'Registered' }}</td><td>{{ $application->created_at->format('j M Y') }}</td><td>{{ $application->submitted_at?->format('j M Y') ?? '—' }}</td><td>{{ $application->confirmed_at?->format('j M Y') ?? ($application->isSubmitted() ? 'Awaiting confirmation' : 'Not submitted') }}</td><td><a class="fm-text-link" href="{{ route('admin.travel.show', $application) }}">View application →</a></td></tr>
            @empty
                <tr><td colspan="7">No applications have been submitted yet.</td></tr>
            @endforelse
        </tbody></table>
    </div>
    @include('forms.partials.pagination', ['paginator' => $applications])
@endsection
