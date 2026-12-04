<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">
        <title>@yield('title', 'Loan review | GPA')</title>
        @fonts('instrument-sans')
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="corporate-site loan-review" data-private-page>
        <a class="skip-link" href="#review-content">Skip to applications</a>
        <header class="loan-review-header">
            <a class="brand" href="{{ route('loans.index') }}">@include('partials.brand-mark')<strong>Loan review</strong></a>
            <form action="{{ route('admin.logout') }}" method="POST">
                @csrf
                <button class="auth-text-button" type="submit">Sign out</button>
            </form>
        </header>
        <main id="review-content" class="loan-review-content">@yield('content')</main>
    </body>
</html>
