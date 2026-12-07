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
                <h2>Global Preperation Academy (GPA)</h2>
                <p style="font-size: 1.5em">is an auxiliary educational institute dedicated to the advancement of youth and studies in the caribbean.</p>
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
                    <details class="gpa-biography">
                        <summary class="gpa-button gpa-button-gold">
                            <span class="gpa-biography-expand">Read more</span>
                            <span class="gpa-biography-collapse">Read less</span>
                            @include('partials.admin.icon', ['name' => 'arrow'])
                        </summary>
                        <div class="gpa-biography-content">
                            <p>Harry Logan began his professional career as Assistant Publicity Officer with the largest social work agency in the Caribbean. This role exposed him to the value of skills training and the importance of equipping young people with the life skills needed to navigate an increasingly complex world.</p>
                            <p>During his early years of service, he travelled extensively throughout Jamaica, including some of the country's most remote communities. These experiences gave him firsthand insight into the transformative impact of youth camps, skills training programmes, and community cooperation on individual and community development.</p>
                            <p>Mr. Logan played an integral role in the introduction of the Canada World Youth Exchange Programme, which paired local youth leaders with counterparts from Canada. Through this initiative, participants spent extended periods living and working in each other's communities while collaborating to address local challenges and support community development efforts.</p>
                            <p>He later worked in disaster preparedness and management across the Caribbean, serving on the development communications team for the Pan Caribbean Disaster Preparedness and Prevention Project (PCDPPP) based in Antigua. He also contributed to the World Meteorological Organization's Flood Plain Mapping Project (FPMP) through Jamaica's Office of Disaster Preparedness and Emergency Management (ODPEM).</p>
                            <p>Mr. Logan subsequently became Eastern Caribbean Director of Joyst Caribbean Student Services, headquartered in Trinidad and Tobago. In this capacity, he introduced the Work and Travel Programme, providing opportunities for summer employment in the United States, as well as the IAESTE STEM Internship Exchange Programme.</p>
                            <p>He later became the first Customer Affairs Analyst at the Office of Utilities Regulation (OUR) in Jamaica. There, he was responsible for producing the quarterly and annual Quality of Service Assessment Reports, which have become widely recognized benchmarks for measuring customer service performance among Jamaica's public utility providers.</p>
                            <p>Mr. Logan also served in middle management at the Tax Administration Jamaica (TAJ), where he spent many years as a tax administrator, contributing to the effective administration of the country's tax system.</p>
                            <p>Youth development and regional integration remain close to his heart. He firmly believes that education, exposure, and lifelong learning are powerful tools that can change family circumstances and alter life trajectories for generations.</p>
                            <p>Mr. Logan is an alumnus of the University of the West Indies, Mona, where he studied Integrated Communications. He also attended the Management Institute for National Development (MIND) and remains an avid observer of regional development and public policy across the Caribbean.</p>
                        </div>
                    </details>
                </div>
            </div>
        </div>
    </section>

    <section class="gpa-callout gpa-callout-center">
        <div class="gpa-container">
            <h2>Join the Movement</h2>
            <p>Together we are creating opportunities for Caribbean youth to thrive.</p>
            <a href="{{ route('gpa.programs') }}" class="gpa-button gpa-button-gold">Explore Our Programmes</a>
        </div>
    </section>
@endsection
