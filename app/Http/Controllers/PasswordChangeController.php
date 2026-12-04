<?php

namespace App\Http\Controllers;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class PasswordChangeController extends Controller
{
    public function edit(): View
    {
        return view('auth.change-password');
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'password' => [
                'required',
                'confirmed',
                Password::min(14)->letters()->mixedCase()->numbers()->symbols(),
                function (string $attribute, mixed $value, Closure $fail) use ($request): void {
                    if (is_string($value) && Hash::check($value, (string) $request->user()->password)) {
                        $fail('Choose a password different from your temporary password.');
                    }
                },
            ],
        ]);

        $request->user()->forceFill([
            'password' => $validated['password'],
            'must_change_password' => false,
        ])->save();

        $request->session()->regenerate();

        return redirect()
            ->route('dashboard')
            ->with('status', 'Password updated. Complete two-step verification to continue.');
    }
}
