@extends('layouts.admin')
@section('title', 'Review Work & Travel — GPA')
@section('content')
    <a class="fm-text-link" href="{{ route('admin.travel.index') }}">← Back to applications</a>
    <div class="admin-page-heading"><div><p class="admin-eyebrow">{{ $application->year }} APPLICATION</p><h1>{{ $application->user?->name }}</h1></div></div>
    <section class="admin-card fm-stack">
        <h2>Submitted information</h2>
        <dl>@foreach ($application->application as $key => $value)<div><dt>{{ ucwords(str_replace('_', ' ', $key)) }}</dt><dd>{{ is_array($value) ? implode(', ', $value) : (is_bool($value) ? ($value ? 'Yes' : 'No') : ($value ?? '—')) }}</dd></div>@endforeach</dl>
        <h2>Payment information</h2>
        <dl>@foreach ($application->payment as $key => $value)<div><dt>{{ $key }}</dt><dd>{{ $value ?? '—' }}</dd></div>@endforeach</dl>
        <a class="admin-button" href="{{ route('admin.travel.receipt', $application) }}">Download payment receipt</a>
    </section>
    <section class="admin-card fm-stack">
        <h2>Application progress</h2>
        @foreach ($application->stages as $stage)
            <form class="fm-stack" method="post" action="{{ route('admin.travel.update', $application) }}">
                @csrf @method('PATCH')
                <h3>{{ $stage['stagename'] }}</h3><input type="hidden" name="stage" value="{{ $stage['stagecode'] }}">
                <label>Status<select name="status">@foreach (['NOT_STARTED' => 'Not started', 'IN_PROGRESS' => 'In progress', 'ACTION_REQUIRED' => 'Action required', 'COMPLETED' => 'Completed'] as $code => $label)<option value="{{ $code }}" @selected($stage['statuscode'] === $code)>{{ $label }}</option>@endforeach</select></label>
                <label>Notes<textarea name="notes" maxlength="2000">{{ $stage['notes'] ?? '' }}</textarea></label>
                <button class="admin-button admin-button-primary" type="submit">Save stage</button>
            </form>
        @endforeach
    </section>
@endsection
