@extends('admin.layout')

@section('title', $registration ? 'Edit registration' : 'Add registration')

@section('body')
<main class="admin-shell">
    <header class="admin-header">
        <h1 style="font-family:var(--font-display);margin:0">{{ $registration ? 'Edit registration' : 'Add registration' }}</h1>
        <a class="admin-button secondary" href="{{ route('admin.registrations.index') }}">Back</a>
    </header>

    <section class="admin-card admin-form">
        @if ($errors->any())
            <div class="admin-status" style="background:#fff0f0;color:#8b2f38">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ $registration ? route('admin.registrations.update', $registration['id']) : route('admin.registrations.store') }}">
            @csrf
            @if ($registration)
                @method('PUT')
            @endif
            <div class="form-field">
                <label for="full_name">Full name</label>
                <input id="full_name" name="full_name" type="text" value="{{ old('full_name', $registration['full_name'] ?? '') }}" required>
            </div>
            <div class="form-field">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email', $registration['email'] ?? '') }}" required>
            </div>
            <div class="form-field">
                <label for="ticket_type">Ticket type</label>
                <select id="ticket_type" name="ticket_type" required>
                    @foreach (['Regular', 'VIP', 'Meet & Greet'] as $type)
                        <option value="{{ $type }}" @selected(old('ticket_type', $registration['ticket_type'] ?? '') === $type)>{{ $type }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-field">
                <label for="ticket_count">Number of tickets</label>
                <input id="ticket_count" name="ticket_count" type="number" min="1" max="6" value="{{ old('ticket_count', $registration['ticket_count'] ?? 1) }}" required>
            </div>
            <button class="admin-button" type="submit">{{ $registration ? 'Save changes' : 'Create registration' }}</button>
        </form>
    </section>
</main>
@endsection
