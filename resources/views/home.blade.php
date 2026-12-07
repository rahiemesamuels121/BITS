@extends('layouts.gpa')

@section('title', 'GPA Caribbean | Education, Work & Leadership')
@section('description', 'Explore education, leadership and international work programmes designed to help young people across the Caribbean take their next step.')

@section('content')
    @php
        $carouselSlides = config('gpa.carousel_slides');
    @endphp
    <div class="gpa-home-page">
        <section class="gpa-home-hero" aria-labelledby="home-title" aria-roledescription="carousel" data-gpa-carousel>
            <div class="gpa-container gpa-home-hero-layout">
                <div class="gpa-hero-copy">
                    <h1 id="home-title" class="sr-only">GPA Caribbean</h1>
                    <img class="gpa-hero-logo" src="{{ asset('images/gpa-logo.png') }}" alt="GPA Caribbean — Global Preparation Academy" width="2715" height="2035" fetchpriority="high">
                    <p class="gpa-hero-description">Empowering Caribbean youth through global knowledge, skills development, transformative opportunities and practical real-world experiences</p>
                </div>
                @include('partials.gpa-carousel', ['slides' => $carouselSlides])
            </div>
            <div class="gpa-container gpa-carousel-footer">
                <div class="gpa-carousel-copy" aria-live="polite" aria-atomic="true">
                    @foreach ($carouselSlides as $slide)
                        <div class="gpa-carousel-caption" id="gpa-slide-caption-{{ $loop->index }}" data-gpa-caption aria-hidden="{{ $loop->first ? 'false' : 'true' }}">
                            <h2 class="gpa-carousel-title">@include('partials.admin.icon', ['name' => 'info'])<span>{{ $slide['title'] }}</span></h2>
                            <p class="gpa-carousel-description">{{ $slide['description'] }}</p>
                        </div>
                    @endforeach
                </div>
                <div class="gpa-carousel-controls" aria-label="Slideshow controls" hidden>
                    <button type="button" data-gpa-playback aria-label="Play slideshow"><span aria-hidden="true">▶</span></button>
                    @foreach ($carouselSlides as $slide)
                        <button type="button" data-gpa-slide="{{ $loop->index }}" aria-label="Show {{ $slide['title'] }} slide" aria-controls="gpa-slide-image-{{ $loop->index }} gpa-slide-caption-{{ $loop->index }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}"></button>
                    @endforeach
                </div>
            </div>
        </section>
        <section class="gpa-section" id="what-we-do" aria-labelledby="programs-title">
            <div class="gpa-container">
                <div class="gpa-section-intro">
                    <div>
                        <p class="gpa-eyebrow">Our programmes</p>
                        <h2 id="programs-title">Find your next opportunity</h2>
                    </div>
                    <p>Gain experience abroad, pursue further education, or develop the skills to lead in your community.</p>
                </div>
                <div class="gpa-grid gpa-grid-three">
                    <a class="gpa-panel gpa-pathway gpa-tint-gold" href="{{ route('gpa.travel.create') }}">
                        <span class="gpa-card-icon">@include('partials.admin.icon', ['name' => 'airplane'])</span>
                        <h3>Work &amp; Travel</h3>
                        <p>Gain international employment experience and build practical skills in a new culture.</p>
                        <strong>Explore Work &amp; Travel</strong>
                    </a>
                    <a class="gpa-panel gpa-pathway" href="{{ route('gpa.programs') }}">
                        <span class="gpa-card-icon">@include('partials.admin.icon', ['name' => 'education'])</span>
                        <h3>Education Programmes</h3>
                        <p>Find learning opportunities that support your academic, professional and personal goals.</p>
                        <strong>Explore Education</strong>
                    </a>
                    <a class="gpa-panel gpa-pathway" href="{{ route('gpa.about') }}">
                        <span class="gpa-card-icon">@include('partials.admin.icon', ['name' => 'users'])</span>
                        <h3>Youth Leadership</h3>
                        <p>Build confidence, strengthen your leadership skills and make meaningful professional connections.</p>
                        <strong>Explore Leadership</strong>
                    </a>
                </div>
            </div>
        </section>

        <section class="gpa-section gpa-surface" id="about" aria-labelledby="about-title">
            <div class="gpa-container gpa-image-layout">
                <img src="{{ asset('images/gpa-campus-collaboration.jpg') }}" alt="Young adults sharing ideas around a table in a campus learning space" width="1320" height="990" loading="lazy">
                <div>
                    <p class="gpa-eyebrow">About GPA Caribbean</p>
                    <h2 id="about-title">Preparing young people for what comes next</h2>
                    <p>GPA Caribbean connects young people with education, mentorship, professional development and opportunities. Our programmes help participants build skills they can use in their careers and communities.</p>
                    <a href="{{ route('gpa.about') }}" class="gpa-button gpa-button-outline">Learn About GPA</a>
                </div>
            </div>
        </section>

        <section class="gpa-section gpa-tint-blue" aria-labelledby="process-title">
            <div class="gpa-container">
                <div class="gpa-section-intro">
                    <div>
                        <p class="gpa-eyebrow">How it works</p>
                        <h2 id="process-title">Your journey with GPA</h2>
                    </div>
                </div>
                <ol class="gpa-process">
                    <li><h3>Discover</h3><p>Explore programmes and choose an opportunity that fits your goals.</p></li>
                    <li><h3>Apply</h3><p>Complete your application and submit the required information.</p></li>
                    <li><h3>Prepare</h3><p>Get guidance as you prepare to take part in your program.</p></li>
                    <li><h3>Grow</h3><p>Put your skills to work and build experience for your next step.</p></li>
                </ol>
            </div>
        </section>

        <section class="gpa-section" aria-labelledby="updates-title">
            <div class="gpa-container">
                <div class="gpa-section-intro">
                    <div>
                        <p class="gpa-eyebrow">Latest updates</p>
                        <h2 id="updates-title">News &amp; stories</h2>
                    </div>
                </div>
                @if ($articles === [])
                    <p>There are no news updates to show right now.</p>
                @else
                    <div class="gpa-grid gpa-grid-three">
                        @foreach ($articles as $article)
                            @php
                                $date = !empty($article['createddate']) ? date_create_immutable($article['createddate']) : null;
                                $link = $article['hyperlink'] ?? '';
                            @endphp
                            <article class="gpa-panel gpa-news-card">
                                @if ($article['imageurl'])<img class="gpa-news-image" src="{{ $article['imageurl'] }}" alt="{{ $article['imagealt'] }}" width="1200" height="675" loading="lazy" decoding="async">@endif
                                <div class="gpa-news-copy">
                                    @if ($date)
                                        <time datetime="{{ $date->format('Y-m-d') }}">{{ $date->format('M d, Y') }}</time>
                                    @endif
                                    <h3>{{ $article['title'] ?? '' }}</h3>
                                    <p>{{ $article['shortdescription'] ?? '' }}</p>
                                    @if (filter_var($link, FILTER_VALIDATE_URL) && in_array(strtolower(parse_url($link, PHP_URL_SCHEME)), ['https', 'http'], true))
                                        <a class="gpa-text-link" href="{{ $link }}" target="_blank" rel="noopener noreferrer">Read More</a>
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        @if ($testimonials !== [])
            <section class="gpa-section gpa-surface" aria-labelledby="testimonials-title">
                <div class="gpa-container">
                    <div class="gpa-section-intro">
                        <div>
                            <p class="gpa-eyebrow">Testimonials</p>
                            <h2 id="testimonials-title">What people are saying</h2>
                        </div>
                    </div>
                    <div class="gpa-grid gpa-grid-two">
                        @foreach ($testimonials as $testimonial)
                            <figure class="gpa-panel gpa-testimonial">
                                <blockquote>{{ $testimonial['testimonialbody'] ?? '' }}</blockquote>
                                <figcaption><strong>{{ $testimonial['username'] ?? '' }}</strong><br>{{ $testimonial['testimonialtitle'] ?? '' }}</figcaption>
                            </figure>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        <section class="gpa-callout" aria-labelledby="next-step-title">
            <div class="gpa-container gpa-section-intro">
                <h2 id="next-step-title">Ready to take the next step?</h2>
                <div class="gpa-actions">
                    <a class="gpa-button gpa-button-gold" href="{{ route('gpa.programs') }}">Explore Programmes</a>
                    <a class="gpa-button gpa-button-outline" href="{{ route('gpa.contact') }}">Contact Us</a>
                </div>
            </div>
        </section>
    </div>
@endsection
