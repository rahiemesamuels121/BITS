@extends('layouts.gpa')

@section('title', 'Who We Are | GPA Caribbean')
@section('description', 'Building the next generation of Caribbean leaders, innovators, entrepreneurs, and professionals.')

@section('content')
    <section class="gpa-page-hero">
        <div class="gpa-container">
            <p class="gpa-eyebrow">About GPA Caribbean</p>
            <h1>Who we are</h1>
            <p>Building the next generation of Caribbean leaders, innovators, entrepreneurs, and professionals.</p>
        </div>
    </section>

    <section class="gpa-section">
        <div class="gpa-container gpa-image-layout gpa-image-layout-narrow">
            <img src="{{ asset('images/gpa-campus-collaboration.jpg') }}" alt="Young adults sharing ideas at a campus table" width="1320" height="990">
            <div>
                <p>GPA Caribbean is a regional youth development and empowerment organisation dedicated to preparing the next generation of Caribbean leaders, innovators, entrepreneurs, and professionals.</p>
                <p>Through leadership development, skills training, entrepreneurship support, and international opportunities, we help young people unlock their potential and contribute to a stronger, more connected Caribbean.</p>
            </div>
        </div>
    </section>

    <section class="gpa-container gpa-grid gpa-grid-two gpa-about-purpose" aria-label="Mission and vision">
        <article class="gpa-panel gpa-tint-gold">
            <h2>@include('partials.admin.icon', ['name' => 'target']) Our Mission</h2>
            <p>To empower Caribbean youth and nurture professional growth through transformative training, international exchange and travel opportunities, STEM-focused internships, entrepreneurship development, and leadership programmes.</p>
        </article>
        <article class="gpa-panel gpa-tint-blue">
            <h2>@include('partials.admin.icon', ['name' => 'eye']) Our Vision</h2>
            <p>To create a globally competitive, innovative, and interconnected Caribbean youth community that drives sustainable economic growth, regional cooperation, and social transformation.</p>
        </article>
    </section>

    <section class="gpa-section gpa-surface" aria-labelledby="gpa-leadership-title">
        <div class="gpa-container">
            <h2 id="gpa-leadership-title">Meet Our Principal Officer</h2>
            <div class="gpa-image-layout gpa-image-layout-narrow gpa-leadership">
                <figure>
                    <img src="{{ asset('images/principal_officer.png') }}" alt="Harry Logan" loading="lazy">
                    <figcaption><strong>Harry Logan</strong><br>Principal Officer</figcaption>
                </figure>
                <div class="gpa-panel">
                    <p>Harry Logan has dedicated his career to youth development, regional cooperation, public service, disaster preparedness, and educational exchange.</p>
                    <p>Throughout his professional journey he has worked across multiple Caribbean territories, helping create opportunities for young people through training, international exchanges, internships, and workforce development programmes.</p>
                    <p>His leadership continues to shape GPA Caribbean's vision of creating pathways that connect Caribbean youth to education, entrepreneurship, and regional opportunities.</p>
                    <button type="button" class="gpa-button gpa-button-gold" disabled>Read Full Biography</button>
                </div>
            </div>
        </div>
    </section>

    <section class="gpa-callout gpa-callout-center">
        <div class="gpa-container">
            <h2>Join the Movement</h2>
            <p>Together we are creating opportunities for Caribbean youth to thrive.</p>
            <a href="{{ route('gpa.programs') }}" class="gpa-button gpa-button-gold">Explore Our Programs</a>
        </div>
    </section>
@endsection
