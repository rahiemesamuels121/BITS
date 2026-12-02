@extends('layouts.app')
@section('title', 'Loan application | BITS')
@section('description', 'Apply for a loan in five steps.')
@section('content')
    <section class="loan-application-page" aria-label="Loan application" data-private-page>
        @if(session('loan_receipt'))
            <div class="fr-message" role="status">
                <h1>Application received</h1>
                <p>Your application reference is <strong>{{ session('loan_receipt') }}</strong>.</p>
                <a class="text-link" href="{{ route('home') }}">Return home</a>
            </div>
        @else
            @can('review-loan-applications')
                <p class="loan-account-action"><a class="text-link" href="{{ route('loans.index') }}">Open loan review</a></p>
            @endcan
            <x-form-renderer :schema="$schema" :settings="['layout' => 'steps', 'submit_text' => 'Submit application']" :action="route('loans.store')" />
        @endif
    </section>
@endsection
