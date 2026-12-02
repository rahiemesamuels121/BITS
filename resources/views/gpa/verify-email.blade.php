@extends('layouts.gpa')

@section('title', 'Check Your Email | GPA Caribbean')

@section('content')
    <section class="gpa-container gpa-section gpa-narrow">
        <div class="gpa-panel gpa-stack">
            @include('partials.gpa-brand')
            <h1>Check Your Email</h1>
            @php($email = request()->query('email'))
            <p>We've sent a verification link to <strong>{{ is_string($email) ? $email : '' }}</strong></p>
            <p>Click the verification link in your email to activate your account.</p>
            <ul>
                <li>Verification emails usually arrive within one minute.</li>
                <li>Check your Spam or Junk folder.</li>
                <li>Leave this page open while you verify your account.</li>
            </ul>
            <div class="gpa-actions">
                <button class="gpa-button gpa-button-blue" type="button" disabled>Resend Verification Email</button>
                <a class="gpa-text-link" href="{{ route('gpa.account.register') }}">Use a different email address</a>
                <a class="gpa-button gpa-button-outline" href="{{ route('gpa.account.login') }}">I've Verified My Email</a>
            </div>
        </div>
    </section>
@endsection
