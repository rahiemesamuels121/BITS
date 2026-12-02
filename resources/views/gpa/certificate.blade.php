@extends('layouts.gpa')

@section('title', 'Certificate of Completion | GPA Caribbean')

@section('content')
    <section class="gpa-container gpa-section">
        <article class="gpa-certificate">
            @include('partials.gpa-brand')
            <h1>Certificate of Completion</h1>
            <p>This certifies that</p>
            <h2>John Smith</h2>
            <p>has successfully completed</p>
            <h3>Drone Training &amp; Basic Operations</h3>
            <p>{{ now()->format('F d, Y') }}</p>
            <p>Certificate #: GPA-2026-00015</p>
        </article>
    </section>
@endsection
