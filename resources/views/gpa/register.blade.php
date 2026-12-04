@extends('layouts.gpa')

@section('title', 'Create Your Account | GPA Caribbean')

@section('content')
    <section class="gpa-container gpa-section gpa-auth-layout">
        <div class="gpa-auth-intro">
            @include('partials.gpa-brand')
            <h1>Create Your Account</h1>
            <p>Register to access training programmes, certifications, courses and your personal dashboard.</p>
        </div>
        <div class="gpa-panel gpa-stack gpa-auth-form">
            <a class="gpa-auth-close" href="{{ route('home') }}" aria-label="Close registration">×</a>
            <div>
                <h2>Create Account</h2>
                <p>Fill in your information below</p>
            </div>
            @if ($errors->any())
                <ul class="gpa-error" role="alert">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif
            <form class="gpa-stack" method="post" action="{{ route('gpa.account.store') }}">
                @csrf
                <label class="gpa-field">Register As
                    <select name="roleId" required data-gpa-account-type>
                        <option value="">Select Account Type</option>
                        <option value="2" @selected(old('roleId') === '2')>Individual</option>
                        <option value="1" @selected(old('roleId') === '1')>Organization</option>
                    </select>
                </label>
                <label class="gpa-field" data-gpa-organization>Organization Name
                    <input name="organization" placeholder="Enter your organization's name" value="{{ old('organization') }}" autocomplete="organization">
                </label>
                <div class="gpa-field-grid">
                    <label class="gpa-field">First Name<input name="firstname" placeholder="Enter your first name" value="{{ old('firstname') }}" autocomplete="given-name" required></label>
                    <label class="gpa-field">Last Name<input name="lastname" placeholder="Enter your last name" value="{{ old('lastname') }}" autocomplete="family-name" required></label>
                </div>
                <label class="gpa-field">Email Address
                    <input type="email" name="email" placeholder="example@email.com" value="{{ old('email') }}" autocomplete="email" required>
                </label>
                <label class="gpa-field">Contact Number
                    <input type="tel" name="telephone" placeholder="+1 (876) 555-1234" value="{{ old('telephone') }}" autocomplete="tel">
                </label>
                <label class="gpa-field">Address
                    <textarea name="address" rows="3" placeholder="Enter your address" autocomplete="street-address">{{ old('address') }}</textarea>
                </label>
                <label class="gpa-field">Password
                    <input type="password" name="password" placeholder="Create a password" autocomplete="new-password" required>
                </label>
                <button class="gpa-button gpa-button-gold" type="submit">Create Account</button>
            </form>
            <p>Already have an account? <a class="gpa-text-link" href="{{ route('gpa.account.login') }}">Sign In</a></p>
        </div>
    </section>
@endsection
