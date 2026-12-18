<?php

namespace App\Http\Controllers;

use App\Models\TicketOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function index(Request $request): View
    {
        $orders = TicketOrder::query()
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return view('tickets.index', compact('orders'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatedReservation($request);

        $user = $request->user();

        TicketOrder::create([
            'user_id' => $user->id,
            'full_name' => $user->name,
            'email' => $user->email,
            'ticket_type' => $validated['ticket_type'],
            'ticket_count' => $validated['ticket_count'],
            'status' => 'reserved',
        ]);

        return redirect()->route('tickets.index')
            ->with('status', 'Your tickets have been reserved.');
    }

    public function update(Request $request, TicketOrder $ticketOrder): RedirectResponse
    {
        abort_unless($ticketOrder->user_id === $request->user()->id, 403);

        $validated = $this->validatedReservation($request);
        $ticketOrder->update($validated);

        return redirect()->route('tickets.index')
            ->with('status', 'Your reservation has been updated.');
    }

    public function destroy(Request $request, TicketOrder $ticketOrder): RedirectResponse
    {
        abort_unless($ticketOrder->user_id === $request->user()->id, 403);

        $ticketOrder->delete();

        return redirect()->route('tickets.index')
            ->with('status', 'Your reservation has been deleted.');
    }

    /**
     * @return array{ticket_type: string, ticket_count: int}
     */
    private function validatedReservation(Request $request): array
    {
        return $request->validate([
            'ticket_type' => ['required', Rule::in(['Regular', 'VIP', 'Meet & Greet'])],
            'ticket_count' => ['required', 'integer', 'between:1,6'],
        ]);
    }
}
