@extends('layouts.gpa')

@section('content')
    @inject('memberSession', 'App\Services\Auth\GpaSession')
    @php($account = $memberSession->current())
    <div class="gpa-container gpa-dashboard-layout" data-private-page>
        @include('partials.gpa-dashboard-navigation', ['account' => $account])
        <div class="gpa-dashboard-content">
            @yield('dashboard-content')
        </div>
    </div>
@endsection
