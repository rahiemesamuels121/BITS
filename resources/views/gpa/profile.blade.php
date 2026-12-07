@extends('layouts.gpa-dashboard')
@section('title', 'My Profile — GPA')
@section('dashboard-content')
    <div class="admin-page-heading"><div><p class="admin-eyebrow">YOUR MEMBER ACCOUNT</p><h1>My profile</h1><p>Your contact details help us support your programme applications.</p></div></div>
    @if (! $account->hasCompleteMemberProfile())
        <div class="gpa-notice" role="status"><strong>Complete your profile</strong><p>Please add your address and phone number before applying for a programme.</p></div>
    @endif
    <section class="admin-card content-editor">
        <div class="content-editor-heading"><h2>Contact details</h2><p>{{ $account->name }} · {{ $account->email }}</p></div>
        @if ($editing || $errors->any())
        <form class="fm-stack content-editor-form" method="post" action="{{ route('gpa.account.profile.update') }}">
            @csrf
            @method('PATCH')
            <label>Phone number<input type="tel" name="telephone" value="{{ old('telephone', $account->telephone) }}" autocomplete="tel" maxlength="60" required @error('telephone') aria-invalid="true" aria-describedby="profile-phone-error" @enderror>@error('telephone')<span class="content-editor-error" id="profile-phone-error">{{ $message }}</span>@enderror</label>
            <label>Address<textarea name="address" rows="3" autocomplete="street-address" maxlength="1000" required @error('address') aria-invalid="true" aria-describedby="profile-address-error" @enderror>{{ old('address', $account->address) }}</textarea>@error('address')<span class="content-editor-error" id="profile-address-error">{{ $message }}</span>@enderror</label>
            <div class="fm-create-actions"><a class="admin-button" href="{{ route('gpa.account.profile') }}">Cancel</a><button class="admin-button admin-button-primary" type="submit">{{ session()->has('member.profile_program_id') ? 'Save and continue to application' : 'Save contact details' }}</button></div>
        </form>
        @else
            <dl class="content-applicant-details">
                <div><dt>Phone number</dt><dd>{{ filled($account->telephone) ? $account->telephone : 'Not provided' }}</dd></div>
                <div><dt>Address</dt><dd>{{ filled($account->address) ? $account->address : 'Not provided' }}</dd></div>
            </dl>
            <div class="fm-create-actions"><a class="admin-button admin-button-primary" href="{{ route('gpa.account.profile', ['edit' => 1]) }}">Edit contact details</a></div>
        @endif
    </section>
@endsection
