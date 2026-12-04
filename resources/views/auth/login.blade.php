<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="description" content="Sign in to your client or GPA member account.">
        <meta name="theme-color" content="#00a9ce">
        <title>{{ ($loginPortal ?? '') === 'admin' ? 'Admin Login' : 'Login' }} | GPA Caribbean</title>
        @fonts('instrument-sans')
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <link rel="icon" type="image/png" href="{{ asset('images/gpa-favicon.png') }}">
    </head>
    <body class="corporate-site gpa-site gpa-login-page">
        @php($isAdminLogin = ($loginPortal ?? '') === 'admin')
        @php($isGpaLogin = ($loginPortal ?? 'gpa') === 'gpa')
        <main class="standalone-login-shell" id="main-content">
            <a class="standalone-login-back" href="{{ route('home') }}"><span aria-hidden="true">←</span> Back to main site</a>
            @if (session('status'))
                <div class="status-banner" role="status">{{ session('status') }}</div>
            @endif
            <section class="auth-card gpa-login-card" aria-labelledby="login-title">
                <a class="gpa-login-logo" href="{{ route('home') }}" aria-label="GPA Caribbean home">
                    <img src="{{ asset('images/gpa-logo.png') }}" width="120" height="90" alt="GPA Caribbean">
                </a>

                @auth
                    <p class="eyebrow">YOUR GPA ACCOUNT</p>
                    <h1 id="login-title">You’re signed in.</h1>
                    <p class="auth-description">Welcome back, {{ auth()->user()->name }}.</p>

                    <div class="auth-account">
                        <span class="status-dot" aria-hidden="true"></span>
                        <span>{{ auth()->user()->email }}</span>
                    </div>

                    <a class="button button-primary auth-submit" href="{{ route('home') }}">Return to home <span aria-hidden="true">↗</span></a>
                    <form action="{{ route('logout') }}" method="POST" class="auth-signout">
                        @csrf
                        <button class="auth-text-button" type="submit">Sign out</button>
                    </form>
                @else
                    <p class="eyebrow">{{ $isAdminLogin ? 'ADMINISTRATION' : 'WELCOME BACK' }}</p>
                    <h1 id="login-title">{{ $isAdminLogin ? 'Administrator login' : 'Log in' }}</h1>
                    <p class="auth-description">{{ $isAdminLogin ? 'Sign in to manage clients, contracts, forms and applications.' : 'Access your account, applications and dashboard.' }}</p>
                    @unless ($isAdminLogin)
                    <nav class="login-portals" aria-label="Account type">
                        <a href="{{ route('login') }}" @if ($isGpaLogin) aria-current="page" @endif>GPA Member</a>
                        <a href="{{ route('login', ['portal' => 'client']) }}" @if (! $isGpaLogin) aria-current="page" @endif>Client Login</a>
                    </nav>
                    @endunless

                    @if ($errors->any())
                        <div class="auth-error-summary" role="alert">
                            {{ $errors->first('google') ?: 'Please check your details and try again.' }}
                        </div>
                    @endif

                    <form class="auth-form" action="{{ route($isAdminLogin ? 'admin.login.store' : ($isGpaLogin ? 'gpa.account.authenticate' : 'client.login.store')) }}" method="POST">
                        @csrf

                        <div class="auth-field">
                            <label for="email">Email address</label>
                            <input
                                id="email"
                                name="{{ $isGpaLogin ? 'username' : 'email' }}"
                                type="email"
                                value="{{ old($isGpaLogin ? 'username' : 'email') }}"
                                placeholder="you@company.com"
                                autocomplete="username"
                                inputmode="email"
                                autocapitalize="none"
                                spellcheck="false"
                                maxlength="254"
                                required
                                autofocus
                                @error($isGpaLogin ? 'username' : 'email') aria-invalid="true" aria-describedby="email-error" @enderror
                            >
                            @error($isGpaLogin ? 'username' : 'email')
                                <p class="auth-field-error" id="email-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="auth-field">
                            <label for="password">Password</label>
                            <input
                                id="password"
                                name="password"
                                type="password"
                                placeholder="Enter your password"
                                autocomplete="current-password"
                                required
                                @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                            >
                            @error('password')
                                <p class="auth-field-error" id="password-error">{{ $message }}</p>
                            @enderror
                        </div>

                        @unless ($isGpaLogin)
                        <label class="auth-remember" for="remember">
                            <input id="remember" name="remember" type="checkbox" value="1" @checked(old('remember'))>
                            <span>Keep me signed in</span>
                        </label>
                        @endunless

                        <button class="button button-primary auth-submit" type="submit">
                            Sign in <span class="button-arrow" aria-hidden="true">→</span>
                        </button>
                    </form>

                    @if (! $isGpaLogin && request()->query('from') === 'loan')
                        <p class="auth-help">New applicant? <a class="text-link" href="{{ route('loans.signup') }}">Create an account</a></p>
                    @endif

                    @if ($isGpaLogin)
                        @if (config('services.google.client_id') && config('services.google.client_secret'))
                            <a class="button button-secondary auth-submit" href="{{ route('google.redirect') }}">@include('partials.google-icon') Continue with Google</a>
                            <p class="auth-help">New here? Your first Google sign-in creates your account.</p>
                        @endif
                        <p class="auth-help">New to GPA? <a class="text-link" href="{{ route('gpa.account.register') }}">Create an account</a></p>
                    @else
                        <p class="auth-help">Need access? Contact your account administrator.</p>
                    @endif
                @endauth
            </section>
        </main>
    </body>
</html>
