@extends('layouts.gpa')

@section('title', 'Contact Us | GPA Caribbean')
@section('description', 'Reach out with questions about our programmes, partnerships, and opportunities.')

@section('content')
    <section class="gpa-page-hero">
        <div class="gpa-container">
            <p class="gpa-eyebrow">Contact</p>
            <h1>Get in touch</h1>
            <p>Reach out with questions about our programmes, partnerships, and opportunities.</p>
        </div>
    </section>

    <div class="gpa-container gpa-section gpa-contact-layout">
        <div class="gpa-contact-options">
            <div class="gpa-panel gpa-contact-card">
                <span class="gpa-card-icon">@include('partials.admin.icon', ['name' => 'phone'])</span>
                <div><h2>Call Us</h2><a href="{{ config('gpa.phone_url') }}">{{ config('gpa.phone') }}</a></div>
            </div>
            <div class="gpa-panel gpa-contact-card gpa-contact-whatsapp">
                <span class="gpa-card-icon">@include('partials.social-icon', ['name' => 'whatsapp'])</span>
                <div><h2>WhatsApp</h2><a href="{{ config('gpa.whatsapp_url') }}" target="_blank" rel="noopener noreferrer" aria-label="Chat with GPA on WhatsApp at {{ config('gpa.whatsapp_phone') }}">{{ config('gpa.whatsapp_phone') }} <span aria-hidden="true">↗</span></a><p>Tap to start a chat with GPA.</p></div>
            </div>
            <div class="gpa-panel gpa-contact-card">
                <span class="gpa-card-icon">@include('partials.admin.icon', ['name' => 'mail'])</span>
                <div><h2>Email</h2><a href="mailto:{{ config('gpa.contact_email') }}">{{ config('gpa.contact_email') }}</a></div>
            </div>
            <div class="gpa-panel gpa-contact-card">
                <span class="gpa-card-icon">@include('partials.social-icon', ['name' => 'instagram'])</span>
                <div>
                    <h2>Instagram</h2>
                    <a href="{{ config('gpa.instagram_url') }}" target="_blank" rel="noopener noreferrer">{{ config('gpa.instagram_handle') }}</a>
                </div>
            </div>
        </div>
        <section class="gpa-panel gpa-contact-form" aria-labelledby="contact-form-title">
            <h2 id="contact-form-title">Send us a message</h2>
            <div class="gpa-field-grid">
                <div class="gpa-field">
                    <label for="contact-name">Full name</label>
                    <input id="contact-name" autocomplete="name">
                </div>
                <div class="gpa-field">
                    <label for="contact-email">Email address</label>
                    <input id="contact-email" type="email" autocomplete="email">
                </div>
                <div class="gpa-field gpa-span">
                    <label for="contact-subject">Subject</label>
                    <input id="contact-subject">
                </div>
                <div class="gpa-field gpa-span">
                    <label for="contact-message">Your message</label>
                    <textarea id="contact-message" rows="6"></textarea>
                </div>
            </div>
            <button type="button" class="gpa-button gpa-button-gold" disabled>Send Message</button>
        </section>
    </div>
@endsection
