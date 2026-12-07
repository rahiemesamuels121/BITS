@extends('layouts.gpa-dashboard')
@section('title', 'My Work & Travel — GPA')
@section('dashboard-content')
    <div class="admin-page-heading"><div><p class="admin-eyebrow">MEMBER WORKSPACE</p><h1>My Work &amp; Travel</h1><p>Manage your registrations, complete your application, and follow your journey with GPA.</p></div></div>
    @include('partials.member-work-travel', ['travelSectionHeading' => 'Your applications'])
@endsection
