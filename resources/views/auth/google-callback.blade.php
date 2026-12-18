@extends('auth.layout')

@section('title', 'Completing Google sign-in')

@section('body')
<main class="account-shell">
    <section class="account-card">
        <p class="account-kicker">One moment</p>
        <h1>Signing you in…</h1>
        <p class="account-intro" id="google-auth-message">Please wait while we complete Google sign-in.</p>
    </section>
</main>

<form id="google-session-form" method="POST" action="{{ route('google.session') }}" hidden>
    @csrf
    <input id="google-access-token" name="access_token" type="hidden">
</form>
@endsection
