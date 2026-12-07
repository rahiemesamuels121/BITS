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
                    <li><a class="gpa-footer-contact-link" href="{{ config('gpa.phone_url') }}" aria-label="Call GPA at {{ config('gpa.phone') }}"><span class="gpa-footer-contact-icon" aria-hidden="true">@include('partials.admin.icon', ['name' => 'phone'])</span><span>{{ config('gpa.phone') }}</span></a></li>
                    <li><a class="gpa-footer-contact-link" href="mailto:{{ config('gpa.footer_email') }}" aria-label="Email GPA at {{ config('gpa.footer_email') }}"><span class="gpa-footer-contact-icon" aria-hidden="true">@include('partials.admin.icon', ['name' => 'mail'])</span><span>{{ config('gpa.footer_email') }}</span></a></li>
                    <li><a class="gpa-footer-contact-link" href="{{ config('gpa.whatsapp_url') }}" target="_blank" rel="noopener noreferrer" aria-label="Message GPA on WhatsApp at {{ config('gpa.whatsapp_phone') }}"><span class="gpa-footer-contact-icon" aria-hidden="true">@include('partials.social-icon', ['name' => 'whatsapp'])</span><span>{{ config('gpa.whatsapp_phone') }}</span></a></li>
                    <li><a class="gpa-footer-contact-link" href="{{ config('gpa.instagram_url') }}" target="_blank" rel="noopener noreferrer" aria-label="GPA on Instagram"><span class="gpa-footer-contact-icon" aria-hidden="true">@include('partials.social-icon', ['name' => 'instagram', 'gradientId' => 'gpa-footer-contact-instagram-gradient'])</span><span>{{ config('gpa.instagram_handle') }}</span></a></li>
                </ul>
            </div>
        </div>
        <p class="gpa-footer-bottom">&copy; {{ now()->year }} GPA Caribbean. All rights reserved.</p>
    </div>
</footer>
