<?php

namespace App\Http\Controllers;

use App\Mail\InterestRegistrationConfirmation;
use App\Models\InterestRegistration;
use App\Services\SupabaseRest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use RuntimeException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class InterestRegistrationController extends Controller
{
    public function store(Request $request, SupabaseRest $supabase): JsonResponse
    {
        $validated = $request->validate([
            'fullName' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'ticketType' => ['required', Rule::in(['Regular', 'VIP', 'Meet & Greet'])],
            'ticketCount' => ['required', 'integer', 'between:1,6'],
        ]);

        $attributes = [
            'full_name' => $validated['fullName'],
            'email' => $validated['email'],
            'ticket_type' => $validated['ticketType'],
            'ticket_count' => $validated['ticketCount'],
        ];

        $registration = null;

        try {
            if ($supabase->configured()) {
                $row = $supabase->create('interest_registrations', $attributes);
                $registration = new InterestRegistration;
                $registration->forceFill(array_merge($attributes, $row));
                if (config('mail.interest_registration.enabled')) {
                    Mail::to($registration->email)->send(new InterestRegistrationConfirmation($registration));
                }
            } else {
                $registration = DB::transaction(function () use ($attributes): InterestRegistration {
                    $registration = InterestRegistration::create($attributes);
                    if (config('mail.interest_registration.enabled')) {
                        Mail::to($registration->email)->send(new InterestRegistrationConfirmation($registration));
                    }

                    return $registration;
                });
            }
        } catch (TransportExceptionInterface|RuntimeException $exception) {
            if ($supabase->configured() && $registration?->getAttribute('id')) {
                try {
                    $supabase->delete('interest_registrations', $registration->getAttribute('id'));
                } catch (RuntimeException $cleanupException) {
                    report($cleanupException);
                }
            }

            report($exception);

            if ($exception instanceof RuntimeException) {
                if (str_contains($exception->getMessage(), 'PGRST205')) {
                    return response()->json([
                        'message' => 'Supabase setup is incomplete. Run database/supabase/interest_registrations.sql in the Supabase SQL Editor, then reload the project.',
                    ], 503);
                }

                return response()->json([
                    'message' => $exception->getMessage(),
                ], 503);
            }

            return response()->json([
                'message' => 'We couldn’t send the confirmation email. Please try again in a little while.',
            ], 503);
        }

        return response()->json([
            'message' => config('mail.interest_registration.enabled')
                ? 'Your interest is registered and a confirmation email has been sent.'
                : 'Your interest is registered.',
            'registration' => [
                'fullName' => $registration->full_name,
                'ticketType' => $registration->ticket_type,
                'ticketCount' => $registration->ticket_count,
            ],
        ], 201);
    }
}
