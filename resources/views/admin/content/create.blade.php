@extends('layouts.admin')
@section('title', 'Add '.$title.' — GPA')
@section('content')
    @php($entryLabel = match ($type) { 'programmes' => 'programme', 'services' => 'service', 'articles' => 'article', 'testimonials' => 'testimonial' })
    <a class="fm-text-link" href="{{ route('admin.content.index', $type) }}">← Back to {{ strtolower($title) }}</a>
    <div class="admin-page-heading"><div><p class="admin-eyebrow">WEBSITE CONTENT</p><h1>Add {{ $entryLabel }}</h1><p>Enter the details for your new {{ $entryLabel }}.</p></div></div>
    <section class="admin-card content-editor">
        <div class="content-editor-heading"><h2>Entry details</h2><p>Complete the form below to create your entry.</p></div>
        @include('admin.content.form')
    </section>
@endsection
