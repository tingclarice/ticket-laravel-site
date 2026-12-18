<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class AccountAuthController extends Controller
{
    public function createRegister(): View
    {
        return view('auth.register');
    }

    public function createLogin(): View
    {
        return view('auth.login');
    }

    public function storeRegister(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'email.unique' => 'You already have an account. Please sign in instead.',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('tickets.index');
    }

    public function storeLogin(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! User::query()->where('email', $credentials['email'])->exists()) {
            return back()
                ->withInput(['email' => $credentials['email']])
                ->with('account_prompt', 'You haven’t signed up yet. Please create an account first.');
        }

        if (! Auth::attempt($credentials)) {
            return back()->withErrors(['email' => 'The provided credentials are incorrect.']);
        }

        $request->session()->regenerate();

        return redirect()->route('tickets.index');
    }

    public function googleCallback(): View
    {
        return view('auth.google-callback');
    }

    public function storeGoogleSession(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'access_token' => ['required', 'string'],
        ]);

        try {
            $response = Http::acceptJson()
                ->withToken($validated['access_token'])
                ->withHeaders([
                    'apikey' => (string) config('services.supabase.anon_key'),
                ])
                ->get(rtrim((string) config('services.supabase.url'), '/').'/auth/v1/user');

            if ($response->failed()) {
                throw new RuntimeException('Google authentication could not be verified.');
            }

            $providerUser = $response->json();
            if (! is_array($providerUser)) {
                throw new RuntimeException('Google authentication returned an invalid user response.');
            }

            $email = is_string($providerUser['email'] ?? null) ? strtolower(trim($providerUser['email'])) : null;

            if (! $email) {
                throw new RuntimeException('Google did not provide an email address.');
            }

            $name = is_string($providerUser['user_metadata']['full_name'] ?? null)
                ? $providerUser['user_metadata']['full_name']
                : Str::before($email, '@');

            $user = User::query()->firstOrNew(['email' => $email]);
            $user->name = $name;

            if (! $user->exists) {
                $user->password = Hash::make(Str::random(64));
                $user->email_verified_at = now();
            }

            $user->save();
        } catch (RuntimeException $exception) {
            return redirect()->route('login')
                ->withErrors(['email' => $exception->getMessage()]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('tickets.index');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
