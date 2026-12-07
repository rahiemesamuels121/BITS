@extends('layouts.admin')
@section('title', $title.' — GPA')
@section('content')
    @php($hasApplications = in_array($type, ['programmes', 'services'], true))
    @php($entryLabel = match ($type) { 'programmes' => 'programme', 'services' => 'service', 'articles' => 'article', 'testimonials' => 'testimonial' })
    <div class="admin-page-heading content-list-heading">
        <div><p class="admin-eyebrow">WEBSITE CONTENT</p><h1>{{ $title }}</h1><p>{{ $hasApplications ? 'Select an entry to view applications and applicant details.' : 'Manage the information published on your website.' }}</p></div>
        <a class="admin-button admin-button-primary" href="{{ route('admin.content.create', $type) }}">@include('partials.admin.icon', ['name' => 'plus']) Add {{ $entryLabel }}</a>
    </div>
    <div class="admin-card admin-table-scroll"><table class="admin-table">
        <thead><tr><th>{{ $hasApplications ? ucfirst($entryLabel) : 'Title / name' }}</th>@if($type === 'programmes')<th>Start date</th><th>Duration</th>@endif @if($hasApplications)<th>Applications</th>@endif<th>Updated</th><th>Action</th></tr></thead>
        <tbody>
            @forelse ($records as $item)
                <tr>
                    <td><a class="fm-text-link" href="{{ route($hasApplications ? 'admin.content.show' : 'admin.content.edit', ['type' => $type, 'record' => $item->id]) }}">{{ $hasApplications ? $item->name : ($type === 'testimonials' ? $item->username : $item->title) }}</a></td>
                    @if($type === 'programmes')<td>{{ $item->starts_at?->format('j M Y') ?? 'To be confirmed' }}</td><td>{{ $item->durationLabel() }}</td>@endif
                    @if($hasApplications)<td>{{ $item->registrations_count }}</td>@endif
                    <td>{{ $item->updated_at?->format('j M Y') }}</td>
                    <td><a class="fm-text-link" href="{{ route($hasApplications ? 'admin.content.show' : 'admin.content.edit', ['type' => $type, 'record' => $item->id]) }}">{{ $hasApplications ? 'View applications' : 'Edit' }} →</a></td>
                </tr>
            @empty
                <tr><td colspan="{{ $type === 'programmes' ? 6 : ($hasApplications ? 4 : 3) }}">No entries yet. Use “Add {{ $entryLabel }}” to create your first one.</td></tr>
            @endforelse
        </tbody>
    </table></div>
    @include('forms.partials.pagination', ['paginator' => $records])
@endsection
