@extends('layouts.admin')
@section('title', $title.' — GPA')
@section('content')
    <div class="admin-page-heading"><div><p class="admin-eyebrow">WEBSITE CONTENT</p><h1>{{ $title }}</h1><p>Manage the information published on your website.</p></div></div>
    <section class="admin-card fm-stack"><h2>Create {{ strtolower($title) }}</h2>@include('admin.content.form')</section>
    <div class="admin-card admin-table-scroll"><table class="admin-table"><thead><tr><th>Title / name</th><th>Updated</th><th>Action</th></tr></thead><tbody>
        @forelse ($records as $item)<tr><td>{{ $type === 'programmes' ? $item->name : ($type === 'testimonials' ? $item->username : $item->title) }}</td><td>{{ $item->updated_at?->format('j M Y') }}</td><td><a class="fm-text-link" href="{{ route('admin.content.edit', ['type' => $type, 'record' => $item->id]) }}">Edit →</a></td></tr>
        @empty<tr><td colspan="3">No content yet. Create your first entry above.</td></tr>@endforelse
    </tbody></table></div>
    @include('forms.partials.pagination', ['paginator' => $records])
@endsection
