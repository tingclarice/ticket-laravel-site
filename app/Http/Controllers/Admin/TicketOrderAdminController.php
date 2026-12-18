<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TicketOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TicketOrderAdminController extends Controller
{
    public function edit(TicketOrder $ticketOrder): View
    {
        return view('admin.ticket-orders.form', ['reservation' => $ticketOrder]);
    }

    public function update(Request $request, TicketOrder $ticketOrder): RedirectResponse
    {
        $validated = $request->validate([
            'ticket_type' => ['required', Rule::in(['Regular', 'VIP', 'Meet & Greet'])],
            'ticket_count' => ['required', 'integer', 'between:1,6'],
            'status' => ['required', Rule::in(['reserved', 'confirmed', 'cancelled'])],
        ]);

        $ticketOrder->update($validated);

        return redirect()->route('admin.registrations.index')
            ->with('status', 'Reservation updated.')
            ->with('broadcast_ticket_order_change', true)
            ->with('broadcast_ticket_order_user_id', $ticketOrder->user_id);
    }

    public function destroy(TicketOrder $ticketOrder): RedirectResponse
    {
        $userId = $ticketOrder->user_id;
        $ticketOrder->delete();

        return redirect()->route('admin.registrations.index')
            ->with('status', 'Reservation deleted.')
            ->with('broadcast_ticket_order_change', true)
            ->with('broadcast_ticket_order_user_id', $userId);
    }
}
