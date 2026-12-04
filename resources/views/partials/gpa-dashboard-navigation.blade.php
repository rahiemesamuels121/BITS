<p class="admin-nav-caption">MEMBER WORKSPACE</p>
<nav class="admin-nav" aria-label="Member dashboard">
    <a href="{{ route('gpa.account.dashboard') }}" @if(request()->routeIs('gpa.account.dashboard')) class="is-active" aria-current="page" @endif>@include('partials.admin.icon', ['name' => 'grid'])<span>Dashboard</span></a>
    <a href="{{ route('gpa.account.programs') }}" @if(request()->routeIs('gpa.account.programs')) class="is-active" aria-current="page" @endif>@include('partials.admin.icon', ['name' => 'education'])<span>Programmes</span></a>
    <a href="{{ route('gpa.not-found') }}">@include('partials.admin.icon', ['name' => 'users'])<span>My Profile</span></a>
    <a href="{{ route('gpa.contact') }}">@include('partials.admin.icon', ['name' => 'mail'])<span>Support</span></a>
</nav>
<div class="admin-sidebar-bottom">
    <a class="admin-website-link" href="{{ route('home') }}">@include('partials.admin.icon', ['name' => 'back']) Back to website</a>
    <form class="admin-signout" method="post" action="{{ route('gpa.account.logout') }}">
        @csrf
        <button class="admin-website-link" type="submit">@include('partials.admin.icon', ['name' => 'logout']) Sign out</button>
    </form>
</div>
