<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $this->ensureIsNotRateLimited($request);

        if (! Auth::attempt($request->only('email', 'password'), $request->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey($request));

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey($request));

        $request->session()->regenerate();

        $this->setCabangSession($request);

        if ($request->user()->hasRole('terapis')) {
            $terapis = $request->user()->terapiss()->first();
            if ($terapis) {
                return redirect()->route('terapis.show', $terapis);
            }
        }

        if ($request->user()->hasRole('customer')) {
            $pelanggan = $request->user()->pelanggans()->first();
            if ($pelanggan) {
                return redirect()->route('pelanggans.show', $pelanggan);
            }
        }

        if ($request->user()->hasRole('admin') || $request->user()->hasRole('kasir')) {
            return redirect()->route('penjualans.index');
        }
        

        return redirect()->intended(route('dashboard', absolute: false));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    protected function ensureIsNotRateLimited(Request $request): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey($request), 5)) {
            return;
        }

        event(new Lockout($request));

        $seconds = RateLimiter::availableIn($this->throttleKey($request));

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    public function throttleKey(Request $request): string
    {
        return Str::transliterate(Str::lower($request->string('email')) . '|' . $request->ip());
    }

    protected function setCabangSession(Request $request): void
    {
        $user = Auth::user();
        if ($user && $user->cabangs()->exists()) {
            $cabang = $user->cabangs()->first();
            // Simpan ke session
            session([
                'selected_cabang_id' => $cabang->id,
                'selected_cabang_nama' => $cabang->name,
                'selected_cabang_data' => $cabang
            ]);
        }
    }
}
