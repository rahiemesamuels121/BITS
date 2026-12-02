<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="description" content="@yield('description', ($gpaSite ?? false) ? 'Education, leadership and international work opportunities for young people across the Caribbean.' : 'A calmer approach to service delivery. Explore the BITS service desk concept.')">
        <meta name="theme-color" content="{{ ($gpaSite ?? false) ? '#00A9CE' : '#02AEB9' }}">
        <title>@yield('title', 'BITS')</title>
        @fonts('instrument-sans')
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Audiowide&display=swap" rel="stylesheet">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @if ($gpaSite ?? false)
            <link rel="icon" type="image/png" href="{{ asset('images/gpa-favicon.png') }}">
        @else
            <link rel="icon" type="image/svg+xml" href="{{ asset('images/bits-logo.svg') }}">
        @endif
    </head>
    <body @class(['gpa-site' => $gpaSite ?? false])>
        <a class="skip-link" href="#main-content">Skip to content</a>
        <div class="ambient-background" aria-hidden="true"></div>
        @include('partials.header')
        <div class="page-shell">
            <main class="content-shell" id="main-content">
                @if (session('status'))
                    <div class="status-banner" role="status">{{ session('status') }}</div>
                @endif
                @yield('content')
            </main>
            @include(($gpaSite ?? false) ? 'partials.gpa-footer' : 'partials.footer')
        </div>
        @stack('dialogs')
    </body>
</html>
