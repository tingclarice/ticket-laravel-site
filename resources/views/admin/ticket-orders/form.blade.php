@extends('admin.layout')

@section('title', 'Edit reservation')

@section('body')
<main class="admin-shell">
    <header class="admin-header">
        <h1 style="font-family:var(--font-display);margin:0">Edit reservation</h1>
        <a class="admin-button secondary" href="{{ route('admin.registrations.index') }}">Back</a>
    </header>

    <section class="admin-card admin-form">
        @if ($errors->any())
            <div class="admin-status" style="background:#fff0f0;color:#8b2f38">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('admin.ticket-orders.update', $reservation) }}">
            @csrf
            @method('PUT')
            <div class="form-field">
                <label for="ticket_type">Ticket type</label>
                <select id="ticket_type" name="ticket_type" required>
                    @foreach (['Regular', 'VIP', 'Meet & Greet'] as $type)
                        <option value="{{ $type }}" @selected(old('ticket_type', $reservation->ticket_type) === $type)>{{ $type }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-field">
                <label for="ticket_count">Number of tickets</label>
                <input id="ticket_count" name="ticket_count" type="number" min="1" max="6" value="{{ old('ticket_count', $reservation->ticket_count) }}" required>
            </div>
            <div class="form-field">
                <label for="status">Status</label>
                <select id="status" name="status" required>
                    @foreach (['reserved', 'confirmed', 'cancelled'] as $status)
                        <option value="{{ $status }}" @selected(old('status', $reservation->status) === $status)>{{ $status }}</option>
                    @endforeach
                </select>
            </div>
            <button class="admin-button" type="submit">Save changes</button>
        </form>
    </section>
</main>
@endsection
