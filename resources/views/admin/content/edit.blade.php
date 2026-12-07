@extends('layouts.admin')
@section('title', 'Edit '.$title.' — GPA')
@section('content')
    <a class="fm-text-link" href="{{ route('admin.content.index', $type) }}">← Back to {{ strtolower($title) }}</a>
    <div class="admin-page-heading"><h1>Edit {{ strtolower($title) }}</h1></div>
    <section class="admin-card content-editor">
        <div class="content-editor-heading"><h2>Entry details</h2><p>Update the information below, then save your changes.</p></div>
        @include('admin.content.form')
    </section>
    @if ($registrations->isNotEmpty())
        <section class="admin-card fm-stack"><h2>Member registrations</h2>
            <div class="admin-table-scroll"><table class="admin-table"><thead><tr><th>Member</th><th>Email</th><th>Phone</th><th>Registered</th></tr></thead><tbody>
                @foreach ($registrations as $registration)<tr><td>{{ $registration->user?->name ?? 'Removed account' }}</td><td>{{ $registration->details['Email'] ?? '—' }}</td><td>{{ $registration->details['PhoneNumber'] ?? '—' }}</td><td>{{ $registration->created_at->format('j M Y') }}</td></tr>@endforeach
            </tbody></table></div>
        </section>
    @endif
@endsection
