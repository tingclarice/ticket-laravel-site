@extends('admin.layout')

@section('title', 'Admin login')

@section('body')
<main class="admin-login">
    <section class="admin-card">
        <h1 style="font-family:var(--font-display)">Admin login</h1>
        @if ($errors->any())
            <div class="admin-status" style="background:#fff0f0;color:#8b2f38">
                {{ $errors->first() }}
            </div>
        @endif
        <form id="admin-login-form" method="POST" action="{{ route('admin.login.store') }}">
            @csrf
            <div class="form-field">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus>
            </div>
            <div class="form-field">
                <label for="password">Password</label>
                <div class="password-control">
                    <input id="password" name="password" type="password" required>
                    <button class="password-toggle" type="button" id="password-toggle" aria-controls="password" aria-pressed="false">View</button>
                </div>
            </div>
            <button class="admin-button" type="submit">Sign in</button>
        </form>
        <script>
            const passwordInput = document.getElementById('password');
            const passwordToggle = document.getElementById('password-toggle');

            passwordToggle.addEventListener('click', () => {
                const showPassword = passwordInput.type === 'password';
                passwordInput.type = showPassword ? 'text' : 'password';
                passwordToggle.textContent = showPassword ? 'Hide' : 'View';
                passwordToggle.setAttribute('aria-pressed', showPassword ? 'true' : 'false');
                passwordInput.focus();
            });
        </script>
    </section>
</main>
@endsection
