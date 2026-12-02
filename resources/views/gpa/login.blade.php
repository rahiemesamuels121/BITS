@extends('layouts.gpa')

@section('title', 'Member Login | GPA Caribbean')

@section('content')
    <section class="gpa-container gpa-section gpa-auth-layout">
        <div class="gpa-auth-intro">
            @include('partials.gpa-brand')
            <h2>Welcome back</h2>
            <p>Access your programs, applications, certifications and personal dashboard.</p>
        </div>
        <div class="gpa-panel gpa-stack gpa-auth-form">
            <a class="gpa-auth-close" href="{{ route('home') }}" aria-label="Close login">×</a>
            <div>
                <p class="gpa-eyebrow">Member portal</p>
                <h1>Log in</h1>
            </div>
            @if ($errors->any())
                <ul class="gpa-error" role="alert">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif
            <form class="gpa-stack" method="post" action="{{ route('gpa.account.authenticate') }}">
                @csrf
                <label class="gpa-field">Email address
                    <input type="email" name="username" value="{{ old('username') }}" autocomplete="email" required>
                </label>
                <label class="gpa-field">Password
                    <input type="password" name="password" autocomplete="current-password" required>
                </label>
                <a class="gpa-text-link" href="{{ route('gpa.account.forgot-password') }}">Forgot password?</a>
                <button class="gpa-button gpa-button-gold" type="submit">Log In</button>
            </form>
            <p>New to GPA Caribbean? <a class="gpa-text-link" href="{{ route('gpa.account.register') }}">Create an account</a></p>
        </div>
    </section>
@endsection
