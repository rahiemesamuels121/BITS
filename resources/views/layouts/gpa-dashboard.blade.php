@inject('memberSession', 'App\Services\Auth\GpaSession')
@php($memberAccount = $memberSession->current())
@extends('layouts.admin', ['memberWorkspace' => true, 'memberAccount' => $memberAccount])

@section('content')
    <div class="gpa-dashboard-content">
        @yield('dashboard-content')
    </div>
@endsection
