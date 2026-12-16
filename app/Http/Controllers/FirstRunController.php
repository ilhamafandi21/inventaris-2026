<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class FirstRunController extends Controller
{
    public function __invoke(): RedirectResponse
    {
        if (! User::where('is_admin', true)->exists()) {
            return to_route('setup');
        }

        return Auth::check() ? to_route('dashboard') : to_route('login');
    }
}
