@extends('layouts.loan-review')
@section('title', 'Loan applications | BITS')
@section('content')
    @isset($application)
        <a class="fm-text-link" href="{{ route('loans.index') }}">Back to loan applications</a>
        <h1>Loan application</h1>
        <p>{{ $reference }} · <time datetime="{{ $application['submitted_at'] }}">{{ \Illuminate\Support\Carbon::parse($application['submitted_at'])->format('M j, Y H:i T') }}</time></p>
        @foreach(config('loan-application') as $field)
            @if($field['type'] === 'heading')
                <h2>{{ $field['label'] }}</h2>
            @else
                <p><strong>{{ $field['label'] }}</strong> {{ $application['answers'][$field['field_key']] ?? '' }}</p>
            @endif
        @endforeach
    @else
        <h1>Loan applications</h1>
        @if($references->isEmpty())
            <p>No loan applications have been submitted.</p>
        @else
            <ul class="loan-review-list">
                @foreach($references as $id)
                    <li><a href="{{ route('loans.show', $id) }}">{{ $id }}</a></li>
                @endforeach
            </ul>
        @endif
    @endisset
@endsection
