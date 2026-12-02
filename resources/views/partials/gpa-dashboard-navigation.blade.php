<aside class="gpa-dashboard-sidebar" aria-label="Member dashboard">
    @include('partials.gpa-brand')
    <nav aria-label="Dashboard navigation" class="gpa-dashboard-menu">
        <p>Main</p>
        <a href="{{ route('gpa.account.dashboard') }}" @if(request()->routeIs('gpa.account.dashboard')) aria-current="page" @endif>Dashboard</a>
        <p>Programs</p>
        <a href="{{ route('gpa.travel.progress') }}" @if(request()->routeIs('gpa.travel.progress')) aria-current="page" @endif>Work &amp; Travel</a>
        <a href="{{ route('gpa.programs') }}">Education Programs</a>
        <a href="{{ route('gpa.about') }}">Leadership</a>
        <p>Account</p>
        <a href="{{ route('gpa.not-found') }}">My Profile</a>
        <a href="{{ route('gpa.contact') }}">Support</a>
    </nav>
    <div class="gpa-sidebar-promo gpa-tint-blue">
        <span>Work &amp; Travel</span>
        <strong>2027 Applications</strong>
        <p>Start or continue your application.</p>
        <a class="gpa-text-link" href="{{ route('gpa.travel.progress') }}">View Application <span aria-hidden="true">→</span></a>
    </div>
    <div class="gpa-sidebar-account">
        <span class="gpa-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($account['name'], 0, 1)) }}</span>
        <span><strong>{{ $account['name'] }}</strong><small>GPA Member</small></span>
        <form method="post" action="{{ route('gpa.account.logout') }}">
            @csrf
            <button class="gpa-icon-button" type="submit" aria-label="Log out" title="Log out">@include('partials.admin.icon', ['name' => 'logout'])</button>
        </form>
    </div>
</aside>
