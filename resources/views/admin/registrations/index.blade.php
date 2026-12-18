@extends('admin.layout')

@section('title', 'Registrations')

@section('body')
<main class="admin-shell">
    <header class="admin-header">
        <h1 style="font-family:var(--font-display);margin:0">Interest registrations</h1>
        <div class="admin-actions">
            <a class="admin-button" href="{{ route('admin.registrations.create') }}">Add registration</a>
            <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button class="admin-button secondary" type="submit">Sign out</button>
            </form>
        </div>
    </header>

    @if (session('status'))
        <div class="admin-status">{{ session('status') }}</div>
    @endif

    @if ($setupError)
        <div class="admin-status" style="background:#fff0f0;color:#8b2f38">
            {{ $setupError }}
        </div>
    @endif

    <section class="admin-card" style="overflow-x:auto">
        <h2 style="font-family:var(--font-display);margin:0 0 16px">Interest registrations</h2>
        <table class="admin-table" id="admin-registration-table" data-broadcast-change="{{ session('broadcast_registration_change') ? 'true' : 'false' }}">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Ticket</th>
                    <th>Count</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($registrations as $registration)
                <tr>
                    <td>{{ $registration['id'] ?? '-' }}</td>
                    <td>{{ $registration['full_name'] }}</td>
                    <td>{{ $registration['email'] }}</td>
                    <td>{{ $registration['ticket_type'] }}</td>
                    <td>{{ $registration['ticket_count'] }}</td>
                    <td>{{ \Illuminate\Support\Str::limit($registration['created_at'] ?? '-', 19, '') }}</td>
                    <td>
                        <div class="admin-actions">
                            <a class="admin-button secondary" href="{{ route('admin.registrations.edit', $registration['id']) }}">Edit</a>
                            <form method="POST" action="{{ route('admin.registrations.destroy', $registration['id']) }}" onsubmit="return confirm('Delete this registration?')">
                                @csrf
                                @method('DELETE')
                                <button class="admin-button danger" type="submit">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7">No registrations yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </section>

    <section class="admin-card" style="overflow-x:auto;margin-top:24px">
        <h2 style="font-family:var(--font-display);margin:0 0 16px">Ticket reservations</h2>
        <table
            class="admin-table"
            id="admin-reservation-table"
            data-broadcast-change="{{ session('broadcast_ticket_order_change') ? 'true' : 'false' }}"
            data-broadcast-user-id="{{ session('broadcast_ticket_order_user_id', '') }}"
        >
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Ticket</th>
                    <th>Count</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($ticketOrders as $order)
                <tr>
                    <td>{{ $order->id }}</td>
                    <td>{{ $order->full_name }}</td>
                    <td>{{ $order->email }}</td>
                    <td>{{ $order->ticket_type }}</td>
                    <td>{{ $order->ticket_count }}</td>
                    <td>{{ $order->status }}</td>
                    <td>{{ $order->created_at?->format('Y-m-d H:i:s') ?? '-' }}</td>
                    <td>
                        <div class="admin-actions">
                            <a class="admin-button secondary" href="{{ route('admin.ticket-orders.edit', $order) }}">Edit</a>
                            <form method="POST" action="{{ route('admin.ticket-orders.destroy', $order) }}" onsubmit="return confirm('Delete this reservation?')">
                                @csrf
                                @method('DELETE')
                                <button class="admin-button danger" type="submit">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8">No ticket reservations yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </section>
</main>
@endsection
