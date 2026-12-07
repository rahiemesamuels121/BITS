@extends('layouts.gpa')

@section('title', 'Work & Travel Information | GPA Caribbean')

@section('content')
    <section class="gpa-page-hero">
        <div class="gpa-container gpa-section-intro">
            <div>
                <p class="gpa-eyebrow">Summer 2027</p>
                <h1>Work &amp; Travel Program</h1>
                <p>Everything you need to know before starting your Summer 2027 Work &amp; Travel application.</p>
            </div>
            <a class="gpa-button gpa-button-outline" href="{{ route('gpa.travel.progress') }}">← Back to Application</a>
        </div>
    </section>

    <div class="gpa-container gpa-section gpa-stack gpa-travel-info">
        <section class="gpa-panel gpa-tint-blue">
            <p class="gpa-eyebrow">Your Summer 2027 Journey</p>
            <h2>Explore. Experience. Grow.</h2>
            <p>Thank you for your interest in the <strong>Work and Travel Program for Summer 2027!</strong> We’re excited at the possibility of being part of your journey—one filled with exciting opportunities, unforgettable memories, and meaningful cultural exchange.</p>
        </section>

        <section class="gpa-panel">
            <p class="gpa-eyebrow">About the Program</p>
            <h2>Designed for Tertiary Students</h2>
            <p>This program is designed for <strong>full-time tertiary students</strong> who are open to exploring life outside of Jamaica, experiencing new cultures, gaining valuable work experience, and building international friendships along the way.</p>
        </section>

        <div class="gpa-grid gpa-grid-two">
            <article class="gpa-panel">
                <p class="gpa-eyebrow">Eligibility</p>
                <h2>Program Requirements</h2>
                <p>To participate in the Summer 2027 Work &amp; Travel Program, you must meet the following requirements:</p>
                <dl class="gpa-description-list">
                    <div><dt>Age Requirement</dt><dd>Be 18 years or older.</dd></div>
                    <div><dt>Full-Time Student</dt><dd>Be a full-time student, enrolled in both semesters, with at least 12 credits per semester.</dd></div>
                    <div><dt>Academic Standing</dt><dd>Have a GPA of 2.0 or higher.</dd></div>
                    <div><dt>Adaptability</dt><dd>Be flexible and adaptable to new environments.</dd></div>
                </dl>
            </article>
            <article class="gpa-panel">
                <p class="gpa-eyebrow">Preparation</p>
                <h2>Required Documents</h2>
                <p>After registering, you will need to submit the following supporting documents:</p>
                <dl class="gpa-description-list">
                    <div><dt>Passport-Sized Photos</dt><dd>Two (2) passport-sized photos.</dd></div>
                    <div><dt>Updated Resume</dt><dd>Submit your most recent resume.</dd></div>
                    <div><dt>Status Letter</dt><dd>Status letter from your institution.</dd></div>
                    <div><dt>Transcript</dt><dd>To be submitted in January and must reflect Semester 2 courses.</dd></div>
                    <div><dt>Valid Passport</dt><dd>Must have at least 6 months validity beyond the program end date.</dd></div>
                    <div><dt>School ID</dt><dd>Copy of your current school identification.</dd></div>
                    <div><dt>Previous U.S. Visas</dt><dd>Copies of any previous U.S. visas, if applicable.</dd></div>
                </dl>
            </article>
        </div>

        <section class="gpa-panel gpa-tint-gold">
            <p class="gpa-eyebrow">Before You Apply</p>
            <h3>Make sure you can meet the program requirements</h3>
            <p>Review the requirements and prepare your documents early. Having your information ready will help make the registration and application process much smoother.</p>
        </section>

        <section class="gpa-panel gpa-tint-blue">
            <p class="gpa-eyebrow">Ready for Summer 2027?</p>
            <h2>Start Your Work &amp; Travel Journey</h2>
            <p>If you meet the requirements and are ready to continue, begin your registration today.</p>
            @if (auth()->user()?->isMember())
                <form method="post" action="{{ route('gpa.travel.register') }}">@csrf<button class="gpa-button gpa-button-gold" type="submit">Register / continue application →</button></form>
            @else
                <a class="gpa-button gpa-button-gold" href="{{ route('gpa.travel.start') }}">Get Started <span aria-hidden="true">→</span></a>
            @endif
        </section>
    </div>
@endsection
