<footer class="gpa-footer" id="{{ $footerContactId ?? 'contact' }}">
    <div class="gpa-container">
        <div class="gpa-footer-grid">
            <div>
                @include('partials.gpa-brand')
                <p>Education, leadership and international work opportunities for young people across the Caribbean.</p>
            </div>
            <nav aria-label="Footer navigation">
                <h2>Explore GPA</h2>
                <ul>
                    <li><a href="{{ route('home') }}">Home</a></li>
                    <li><a href="{{ route('gpa.about') }}">Who We Are</a></li>
                    <li><a href="{{ route('gpa.programs') }}">Programmes</a></li>
                    <li><a href="{{ route('what-we-do') }}">What We Do</a></li>
                    <li><a href="{{ route('gpa.contact') }}">Contact Us</a></li>
                </ul>
            </nav>
            <div>
                <h2>Contact</h2>
                <ul>
                    <li><a href="{{ config('gpa.phone_url') }}">{{ config('gpa.phone') }}</a></li>
                    <li><a href="mailto:{{ config('gpa.footer_email') }}">{{ config('gpa.footer_email') }}</a></li>
                    <li><a href="{{ config('gpa.instagram_url') }}" target="_blank" rel="noopener noreferrer">{{ config('gpa.instagram_handle') }}</a></li>
                </ul>
            </div>
        </div>
        <p class="gpa-footer-bottom">&copy; {{ now()->year }} GPA Caribbean. All rights reserved.</p>
    </div>
</footer>
