<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;

class SetupController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (Auth::check()) {
            return to_route('dashboard');
        }

        if (User::where('is_admin', true)->exists()) {
            return to_route('login');
        }

        return view('auth.setup');
    }

    public function store(Request $request): RedirectResponse
    {
        if (User::where('is_admin', true)->exists()) {
            return to_route('login');
        }

        $attributes = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(12)],
        ]);

        $admin = DB::transaction(function () use ($attributes): ?User {
            if (User::where('is_admin', true)->lockForUpdate()->exists()) {
                return null;
            }

            return User::create([
                'name' => $attributes['name'],
                'email' => $attributes['email'],
                'password' => $attributes['password'],
                'is_admin' => true,
            ]);
        });

        if (! $admin) {
            return to_route('login');
        }

        Auth::login($admin);
        $request->session()->regenerate();

        return to_route('dashboard')->with('success', __('Administrator account created successfully.'));
    }
}
