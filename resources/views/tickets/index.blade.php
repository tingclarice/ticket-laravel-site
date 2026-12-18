@extends('auth.layout')

@section('title', 'Tickets')

@section('body')
<main class="account-shell ticket-shell">
    <header class="ticket-header">
        <a class="account-brand" href="{{ route('home') }}">Laufey <em>Live</em></a>
        <form method="POST" action="{{ route('account.logout') }}">
            @csrf
            <button class="ticket-signout" type="submit">Sign out</button>
        </form>
    </header>

    <section class="account-card ticket-card">
        <p class="account-kicker">Ticket reservations</p>
        <h1>Choose your evening</h1>
        <p class="account-intro">This reservation is for demo purposes and does not collect payment.</p>

        @if (session('status'))
            <p class="account-message success">{{ session('status') }}</p>
        @endif

        <form class="account-form" method="POST" action="{{ route('tickets.store') }}">
            @csrf
            <div class="form-field">
                <label for="ticket-type">Ticket type</label>
                <select id="ticket-type" name="ticket_type" required>
                    <option value="Regular">Regular</option>
                    <option value="VIP">VIP</option>
                    <option value="Meet &amp; Greet">Meet &amp; Greet</option>
                </select>
                @error('ticket_type')<p class="account-message">{{ $message }}</p>@enderror
            </div>
            <div class="form-field">
                <label for="ticket-count">Number of tickets</label>
                <input id="ticket-count" name="ticket_count" type="number" min="1" max="6" value="1" required>
                @error('ticket_count')<p class="account-message">{{ $message }}</p>@enderror
            </div>
            <button class="submit-button" type="submit"><span>Reserve tickets</span></button>
        </form>
    </section>

    <section
        class="account-card reservations"
        id="ticket-reservations"
        data-user-id="{{ auth()->id() }}"
        data-broadcast-change="{{ session('status') ? 'true' : 'false' }}"
    >
        <h2>Your reservations</h2>
        <div id="ticket-reservations-list">
            @forelse ($orders as $order)
                <div class="reservation-row">
                    <div><strong>{{ $order->ticket_type }}</strong><span>{{ $order->ticket_count }} ticket(s)</span></div>
                    <span class="reservation-status">{{ $order->status }}</span>
                </div>
            @empty
                <p class="account-intro">No reservations yet.</p>
            @endforelse
        </div>
    </section>
</main>
@endsection
