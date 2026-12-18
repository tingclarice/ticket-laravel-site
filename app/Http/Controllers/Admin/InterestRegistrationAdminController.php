<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InterestRegistration;
use App\Models\TicketOrder;
use App\Services\SupabaseRest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class InterestRegistrationAdminController extends Controller
{
    private const TABLE = 'interest_registrations';

    public function index(SupabaseRest $supabase): View
    {
        $setupError = null;

        try {
            $registrations = $supabase->configured()
                ? $supabase->list(self::TABLE)
                : InterestRegistration::query()->latest()->get()->map->toArray()->all();
        } catch (RuntimeException $exception) {
            report($exception);
            $registrations = [];
            $setupError = str_contains($exception->getMessage(), 'PGRST205')
                ? 'Supabase setup is incomplete. Run database/supabase/interest_registrations.sql in the Supabase SQL Editor, then reload this page.'
                : $exception->getMessage();
        }

        $ticketOrders = TicketOrder::query()
            ->latest()
            ->get();

        return view('admin.registrations.index', compact('registrations', 'ticketOrders', 'setupError'));
    }

    public function create(): View
    {
        return view('admin.registrations.form', ['registration' => null]);
    }

    public function store(Request $request, SupabaseRest $supabase): RedirectResponse
    {
        $attributes = $this->validated($request);

        if ($supabase->configured()) {
            $supabase->create(self::TABLE, $attributes);
        } else {
            InterestRegistration::create($attributes);
        }

        return redirect()->route('admin.registrations.index')
            ->with('status', 'Registration created.')
            ->with('broadcast_registration_change', true);
    }

    public function edit(string $id, SupabaseRest $supabase): View
    {
        $registration = $supabase->configured()
            ? $supabase->find(self::TABLE, $id)
            : InterestRegistration::query()->findOrFail($id)->toArray();

        abort_if($registration === null, 404);

        return view('admin.registrations.form', compact('registration'));
    }

    public function update(Request $request, string $id, SupabaseRest $supabase): RedirectResponse
    {
        $attributes = $this->validated($request);

        if ($supabase->configured()) {
            $supabase->update(self::TABLE, $id, $attributes);
        } else {
            InterestRegistration::query()->findOrFail($id)->update($attributes);
        }

        return redirect()->route('admin.registrations.index')
            ->with('status', 'Registration updated.')
            ->with('broadcast_registration_change', true);
    }

    public function destroy(string $id, SupabaseRest $supabase): RedirectResponse
    {
        if ($supabase->configured()) {
            $supabase->delete(self::TABLE, $id);
        } else {
            InterestRegistration::query()->findOrFail($id)->delete();
        }

        return redirect()->route('admin.registrations.index')
            ->with('status', 'Registration deleted.')
            ->with('broadcast_registration_change', true);
    }

    private function validated(Request $request): array
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'ticket_type' => ['required', Rule::in(['Regular', 'VIP', 'Meet & Greet'])],
            'ticket_count' => ['required', 'integer', 'between:1,6'],
        ]);

        return $validated;
    }
}
