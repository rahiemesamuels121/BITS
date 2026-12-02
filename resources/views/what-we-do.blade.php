@extends('layouts.app')

@section('title', 'BITS — Caribbean Business Transformation, Research & Technology')
@section('description', 'BITS delivers research, strategy, innovation and technology solutions that create measurable business and organisational results across the Caribbean.')

@section('content')
    <section class="home-image-section" aria-labelledby="home-image-title">
        <img class="home-image" src="{{ asset('images/bits-service-team.png') }}" alt="The BITS team collaborating" fetchpriority="high">
        <div class="home-image-overlay"><div class="home-image-copy">
            <h1 id="home-image-title">Insight Innovation<br>Impact</h1>
            <p class="home-image-lead">A Caribbean Business Transformation, Research and Technology Solutions Consultancy.</p>
            <div class="home-hero-actions">
                <a class="button button-primary" href="#what-we-do">Explore our expertise <span class="button-arrow" aria-hidden="true">↗</span></a>
                <a class="home-hero-link" href="#about">Discover BITS <span aria-hidden="true">↗</span></a>
            </div>
        </div></div>
        <a class="hero-insight-card" href="#about">
            <span>REGIONAL KNOWLEDGE. REAL RESULTS.</span>
            <strong>Built for Caribbean organisations.</strong>
            <b aria-hidden="true">↗</b>
        </a>
    </section>

    <nav class="home-quick-actions" aria-label="Explore BITS expertise">
        <div class="quick-actions-title"><span>HOW CAN WE</span><strong>MOVE YOU FORWARD?</strong></div>
        <a href="#what-we-do"><span class="quick-action-icon">@include('partials.admin.icon', ['name' => 'search'])</span><span>Research & insight</span><b aria-hidden="true">↗</b></a>
        <a href="#what-we-do"><span class="quick-action-icon">@include('partials.admin.icon', ['name' => 'activity'])</span><span>Strategy & growth</span><b aria-hidden="true">↗</b></a>
        <a href="#what-we-do"><span class="quick-action-icon">@include('partials.admin.icon', ['name' => 'cpu'])</span><span>Technology solutions</span><b aria-hidden="true">↗</b></a>
    </nav>

    <section class="about-section section-padding" id="about" aria-labelledby="about-title">
        <div class="about-visual">
            <div class="about-symbol" aria-hidden="true">@include('partials.brand-mark')<span class="orbit orbit-one"></span><span class="orbit orbit-two"></span><span class="orbit-dot"></span></div>
            <h4 class="about-tagline">Insight. Innovation. Impact</h4>
    
    
        </div>
        <div class="about-copy">
            <p class="eyebrow">WHO WE ARE</p>
            <h1 id="about-title">Business Innovation & Technology Solutions (BITS) Ltd.</h1>
            <p class="about-intro">A multidisciplinary business development, research, innovation and technology solutions consultancy.</p>
            <p>We bring together professional knowledge, practical experience and specialised expertise from across the English-speaking Caribbean.</p>
            <p>We partner with businesses, government institutions and social organisations to strengthen organisational capacity, improve operational performance, develop competitive advantages and unlock new opportunities for growth.</p>
            <p>Our approach combines strategic thinking, evidence-based research, contemporary industry knowledge and technology-driven solutions to deliver practical, innovative and cost-effective results.</p>
            <p>We are particularly committed to helping start-ups and small and medium-sized enterprises build sustainable capacity, while providing larger organisations with agile research, strategic advisory and targeted project support.</p>
            <div class="about-audiences" aria-label="Organisations we support">
                <span>Businesses</span><span>Government</span><span>Social organisations</span>
            </div>
        </div>
    </section>

    <section class="solutions-section section-padding" id="what-we-do" aria-labelledby="what-we-do-title">
        <div class="expertise-heading">
            <p class="eyebrow">WHAT WE DO</p>
            <h2 id="what-we-do-title">Our Areas of Expertise</h2>
            <p class="expertise-tagline">Innovative Thinking. Practical Solutions. Measurable Results.</p>
            <div class="expertise-introduction">
                <p>We help businesses and organisations turn challenges into opportunities through research, strategic thinking, innovative technology and professional expertise.</p>
                <p>Our integrated approach combines insight, experience and practical solutions to strengthen organisational performance, support sustainable growth and deliver meaningful results.</p>
            </div>
        </div>
        <div class="expertise-grid">
            @foreach (config('expertise') as $expertise)
                <details class="expertise-card" data-expertise-card>
                    <summary class="expertise-summary" id="expertise-summary-{{ $loop->iteration }}" aria-controls="expertise-capabilities-{{ $loop->iteration }}" aria-labelledby="expertise-title-{{ $loop->iteration }}" aria-describedby="expertise-description-{{ $loop->iteration }}">
                        <span class="expertise-card-meta">
                            <span class="expertise-icon">@include('partials.admin.icon', ['name' => $expertise['icon']])</span>
                            <span class="expertise-card-index" aria-hidden="true">{{ sprintf('%02d', $loop->iteration) }}</span>
                        </span>
                        <h3 id="expertise-title-{{ $loop->iteration }}">{{ $expertise['title'] }}</h3>
                        <span class="expertise-description" id="expertise-description-{{ $loop->iteration }}">{{ $expertise['description'] }}</span>
                        <span class="expertise-interaction" aria-hidden="true">
                            <span class="expertise-explore">Explore Expertise</span>
                            <span class="expertise-less">Show Less</span>
                            <span class="expertise-indicator">@include('partials.admin.icon', ['name' => 'plus'])</span>
                        </span>
                    </summary>
                    <div class="expertise-capabilities" id="expertise-capabilities-{{ $loop->iteration }}" role="region" aria-labelledby="expertise-title-{{ $loop->iteration }}">
                        <div class="expertise-capabilities-inner">
                            <p class="expertise-capabilities-label">How we can help</p>
                            <ul role="list">
                                @foreach ($expertise['capabilities'] as $capability)
                                    <li>
                                        <img class="expertise-bullet" src="{{ asset('images/bits-bulb.svg') }}" width="16" height="26" alt="" aria-hidden="true">
                                        <span>{{ $capability }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </details>
            @endforeach
        </div>
        <div class="expertise-cta">
            <div>
                <h3>Have a Challenge? Let's Solve It Together.</h3>
                <p>Every organisation faces unique challenges. Discover how BITS can help you develop practical, innovative solutions tailored to your needs.</p>
            </div>
            <a class="button button-primary" href="#contact">Discuss Your Project <span class="button-arrow" aria-hidden="true">↗</span></a>
        </div>
    </section>

    <section class="vision-mission-section section-padding" aria-labelledby="approach-title">
        <div class="vision-mission-heading"><p class="eyebrow">OUR APPROACH AND COMMITMENT</p><h2 id="approach-title">Turning insight into meaningful outcomes.</h2></div>
        <div class="vision-mission-grid approach-grid">
            <article class="purpose-card"><p class="purpose-label">HOW WE WORK</p><h3>Informed by evidence</h3><p>Effective solutions must be informed by sound research, guided by current professional knowledge and strengthened by the intelligent application of technology.</p></article>
            <article class="purpose-card purpose-card-mission"><p class="purpose-label">OUR COMMITMENT</p><h3>Focused on measurable difference</h3><p>We bring together the right expertise, analytical insight and practical resources to address challenges, identify opportunities and translate ideas into meaningful outcomes.</p></article>
        </div>
        <p class="approach-statement">Whether supporting an emerging enterprise, improving the performance of an established business, assisting a government department with public engagement, or helping a social organisation strengthen its development initiatives, our focus remains the same: delivering solutions that make a measurable difference.</p>
    </section>

    <section class="get-started-section" aria-labelledby="corporate-tagline">
        <p class="eyebrow"><span class="status-dot"></span> BUSINESS INNOVATION AND TECHNOLOGY SOLUTIONS</p>
        <h2 id="corporate-tagline">Turning knowledge, innovation and technology into <span>business and organisational results.</span></h2>
        <p>A strategic Caribbean partner for business, institutional and development challenges.</p>
        <a class="button button-primary" href="{{ route('login') }}">Enter the client portal <span class="button-arrow" aria-hidden="true">↗</span></a>
        <span class="cta-orbit" aria-hidden="true"></span>
    </section>
@endsection
