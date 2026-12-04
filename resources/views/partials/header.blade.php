@php($gpaSite = $gpaSite ?? false)
<header @class(['top-nav', 'home-top-nav' => ! $gpaSite && request()->routeIs('what-we-do'), 'gpa-top-nav' => $gpaSite])>
    @if ($gpaSite)
        @include('partials.gpa-brand')
    @else
        <a class="brand" href="{{ route('what-we-do') }}" aria-label="GPA home">
            @include('partials.brand-mark')
            <div class="brand-copy">
                <span class="brand-name">Business Innovation<span class="brand-dot">.</span></span>
                <p class="brand-tagline">&amp; Technology Solutions</p>
            </div>
        </a>
    @endif
    <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="site-navigation" data-menu-toggle>
        <span class="sr-only">Toggle navigation</span>
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16" /></svg>
    </button>
    <nav class="main-nav" id="site-navigation" aria-label="Main navigation" data-open="false">
        <a class="nav-item {{ request()->routeIs('gpa.about') ? 'active' : '' }}" href="{{ route('gpa.about') }}" @if(request()->routeIs('gpa.about')) aria-current="page" @endif>{{ $gpaSite ? 'Who We Are' : 'About Us' }}</a>
        <a class="nav-item {{ request()->routeIs('what-we-do') ? 'active' : '' }}" href="{{ route('what-we-do') }}" @if(request()->routeIs('what-we-do')) aria-current="page" @endif>What We Do</a>
        @if ($gpaSite)
            <a class="nav-item {{ request()->routeIs('gpa.programs', 'gpa.program') ? 'active' : '' }}" href="{{ route('gpa.programs') }}" @if(request()->routeIs('gpa.programs')) aria-current="page" @endif>Programmes</a>
            <a class="nav-item {{ request()->routeIs('gpa.services') ? 'active' : '' }}" href="{{ route('gpa.services') }}" @if(request()->routeIs('gpa.services')) aria-current="page" @endif>Services</a>
        @endif
        <a class="nav-item {{ request()->routeIs('gpa.contact') ? 'active' : '' }}" href="{{ route('gpa.contact') }}" @if(request()->routeIs('gpa.contact')) aria-current="page" @endif>{{ $gpaSite ? 'Contact' : 'Contact Us' }}</a>
    </nav>
    @if ($gpaSite)
        @inject('gpaSession', 'App\Services\Auth\GpaSession')
        <div class="gpa-nav-actions">
            @if ($gpaSession->current())
                <details class="gpa-profile-menu">
                    <summary class="gpa-button gpa-button-outline">My Profile</summary>
                    <div class="gpa-profile-links">
                        <a class="nav-item" href="{{ route('gpa.account.dashboard') }}">Dashboard</a>
                        <form action="{{ route('gpa.account.logout') }}" method="post">
                            @csrf
                            <button type="submit" class="nav-item">Log Out</button>
                        </form>
                    </div>
                </details>
            @else
                <a class="gpa-button gpa-button-outline" href="{{ route('login') }}">Log In</a>
            @endif
        </div>
    @else
        <a class="cta-button header-cta" href="{{ route('login') }}">Log In <span aria-hidden="true">↗</span></a>
    @endif
</header>
