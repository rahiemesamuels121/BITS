@extends('layouts.guest')
@section('title', 'Sign up to apply for a loan | GPA')
@section('description', 'Create an account to start your loan application.')
@section('content')
    <section class="auth-card" aria-labelledby="signup-title">
        <h1 id="signup-title">Sign up to apply for a loan</h1>
        <p class="auth-description">Already have an account? <a class="text-link" href="{{ route('login', ['from' => 'loan']) }}">Sign in</a></p>

        @if($errors->any())
            <ul class="auth-error-summary" role="alert">
                @foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach
            </ul>
        @endif

        @if(config('services.google.client_id') && config('services.google.client_secret'))
            <a class="button button-secondary auth-submit" href="{{ route('google.redirect', ['from' => 'loan']) }}">@include('partials.google-icon') Sign up with Google</a>
        @else
            <button class="button button-secondary auth-submit" type="button" disabled aria-describedby="google-availability">@include('partials.google-icon') Sign up with Google</button>
            <p id="google-availability" class="auth-help">Google sign-up is currently unavailable. You can sign up with email below.</p>
        @endif

        <form class="auth-form" method="POST" action="{{ route('loans.register') }}">
            @csrf
            <div class="auth-field">
                <label for="name">Full name</label>
                <input id="name" name="name" autocomplete="name" maxlength="255" value="{{ old('name') }}" required>
            </div>
            <div class="auth-field">
                <label for="email">Email address</label>
                <input id="email" name="email" type="email" autocomplete="email" maxlength="254" value="{{ old('email') }}" required>
            </div>
            <div class="auth-field">
                <label for="password">Password (at least 12 characters)</label>
                <input id="password" name="password" type="password" autocomplete="new-password" minlength="12" maxlength="72" required>
            </div>
            <div class="auth-field">
                <label for="password_confirmation">Confirm password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
            </div>
            <button type="submit" class="button button-primary auth-submit">Sign up with email</button>
        </form>
    </section>
@endsection
