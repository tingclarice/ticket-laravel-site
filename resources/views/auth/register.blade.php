@extends('auth.layout')

@section('title', 'Create an account')

@section('body')
<main class="account-shell">
    <a class="account-back" href="{{ route('home') }}" aria-label="Back to Laufey Live landing page">
        <span aria-hidden="true">←</span>
        Back to home
    </a>
    <a class="account-brand" href="{{ route('home') }}">Laufey <em>Live</em></a>
    <section class="account-card">
        <p class="account-kicker">Join the night</p>
        <h1>Create an account</h1>
        <p class="account-intro">Register before reserving Laufey Live tickets.</p>

        <form method="POST" action="{{ route('register.store') }}" class="account-form">
            @csrf
            <div class="form-field">
                <label for="register-name">Full name</label>
                <input id="register-name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" required>
                @error('name')<p class="account-message">{{ $message }}</p>@enderror
            </div>
            <div class="form-field">
                <label for="register-email">Email address</label>
                <input id="register-email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required>
                @error('email')<p class="account-message">{{ $message }}</p>@enderror
            </div>
            <div class="form-field">
                <label for="register-password">Password</label>
                <input id="register-password" name="password" type="password" autocomplete="new-password" minlength="8" required>
                @error('password')<p class="account-message">{{ $message }}</p>@enderror
            </div>
            <div class="form-field">
                <label for="register-password-confirmation">Confirm password</label>
                <input id="register-password-confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required>
            </div>
            <p class="account-message" id="account-message" role="alert" hidden></p>
            <button class="submit-button" type="submit"><span>Create account</span></button>
        </form>

        <div class="account-divider"><span>or</span></div>
        <button class="google-auth-button" type="button" data-google-auth>
            <svg viewBox="0 0 18 18" aria-hidden="true">
                <path fill="#4285F4" d="M17.64 9.2c0-.64-.06-1.26-.16-1.84H9v3.48h4.84a4.14 4.14 0 0 1-1.8 2.72v2.26h2.91c1.7-1.57 2.69-3.88 2.69-6.62Z"/>
                <path fill="#34A853" d="M9 18c2.43 0 4.47-.8 5.96-2.18l-2.91-2.26c-.8.54-1.84.86-3.05.86-2.35 0-4.34-1.58-5.05-3.71H.96v2.33A9 9 0 0 0 9 18Z"/>
                <path fill="#FBBC05" d="M3.95 10.71A5.41 5.41 0 0 1 3.67 9c0-.59.1-1.17.28-1.71V4.96H.96A9 9 0 0 0 0 9c0 1.45.35 2.83.96 4.04l2.99-2.33Z"/>
                <path fill="#EA4335" d="M9 3.58c1.32 0 2.5.45 3.44 1.34l2.58-2.58A8.65 8.65 0 0 0 9 0 9 9 0 0 0 .96 4.96l2.99 2.33C4.66 5.16 6.65 3.58 9 3.58Z"/>
            </svg>
            Continue with Google
        </button>

        <p class="account-switch">Already have an account? <a href="{{ route('login') }}">Sign in</a></p>
    </section>
</main>
@endsection
