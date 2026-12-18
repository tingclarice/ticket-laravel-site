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
                <article class="reservation-row">
                    <div class="reservation-summary">
                        <div><strong>{{ $order->ticket_type }}</strong><span>{{ $order->ticket_count }} ticket(s)</span></div>
                        <div class="reservation-meta">
                            <span class="reservation-status">{{ $order->status }}</span>
                            <div class="reservation-controls">
                                <button
                                    class="reservation-button secondary"
                                    type="button"
                                    data-edit-reservation
                                    data-update-url="{{ route('tickets.update', $order) }}"
                                    data-ticket-type="{{ $order->ticket_type }}"
                                    data-ticket-count="{{ $order->ticket_count }}"
                                >Edit</button>
                                <button
                                    class="reservation-button danger"
                                    type="button"
                                    data-cancel-reservation
                                    data-delete-url="{{ route('tickets.destroy', $order) }}"
                                    data-reservation-label="{{ $order->ticket_type }} — {{ $order->ticket_count }} ticket(s)"
                                >Cancel</button>
                            </div>
                        </div>
                    </div>
                </article>
            @empty
                <p class="account-intro">No reservations yet.</p>
            @endforelse
        </div>
    </section>
</main>

<dialog class="account-dialog" id="edit-reservation-dialog" aria-labelledby="edit-reservation-title">
    <div class="account-dialog-card account-dialog-form-card">
        <button class="account-dialog-close" type="button" data-close-dialog aria-label="Close dialog">×</button>
        <p class="account-kicker">Update reservation</p>
        <h2 id="edit-reservation-title">Edit your tickets</h2>
        <form id="edit-reservation-form" class="account-form" method="POST" action="">
            @csrf
            @method('PUT')
            <div class="form-field">
                <label for="edit-ticket-type">Ticket type</label>
                <select id="edit-ticket-type" name="ticket_type" required>
                    <option value="Regular">Regular</option>
                    <option value="VIP">VIP</option>
                    <option value="Meet &amp; Greet">Meet &amp; Greet</option>
                </select>
            </div>
            <div class="form-field">
                <label for="edit-ticket-count">Number of tickets</label>
                <input id="edit-ticket-count" name="ticket_count" type="number" min="1" max="6" value="1" required>
            </div>
            <div class="account-dialog-actions">
                <button class="account-dialog-primary" type="submit">Save changes</button>
                <button class="ticket-signout" type="button" data-close-dialog>Cancel</button>
            </div>
        </form>
    </div>
</dialog>

<dialog class="account-dialog" id="cancel-reservation-dialog" aria-labelledby="cancel-reservation-title">
    <div class="account-dialog-card">
        <button class="account-dialog-close" type="button" data-close-dialog aria-label="Close dialog">×</button>
        <p class="account-kicker">Cancel reservation</p>
        <h2 id="cancel-reservation-title">Are you sure?</h2>
        <p class="account-intro" id="cancel-reservation-summary">This reservation will be permanently cancelled.</p>
        <form id="cancel-reservation-form" method="POST" action="">
            @csrf
            @method('DELETE')
            <div class="account-dialog-actions">
                <button class="account-dialog-primary danger" type="submit">Yes, cancel reservation</button>
                <button class="ticket-signout" type="button" data-close-dialog>Keep reservation</button>
            </div>
        </form>
    </div>
</dialog>
@endsection
