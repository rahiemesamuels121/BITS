@extends('layouts.gpa')

@section('title', 'Page Not Found | GPA Caribbean')

@section('content')
    <section class="gpa-page-hero">
        <div class="gpa-container">
            <p class="gpa-eyebrow">Page not found</p>
            <h1>This page is unavailable</h1>
            <p>The address may have changed. Visit the homepage to find programmes and contact information.</p>
            <a href="{{ route('home') }}" class="gpa-button gpa-button-gold">Back to Home</a>
        </div>
    </section>
@endsection
