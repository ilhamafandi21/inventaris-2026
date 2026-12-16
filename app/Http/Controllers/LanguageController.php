<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LanguageController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $attributes = $request->validate([
            'locale' => ['required', Rule::in(['id', 'en'])],
            'return_to' => ['required', 'string', 'max:2048'],
        ]);

        $destination = $attributes['return_to'];

        if (! str_starts_with($destination, '/') || str_starts_with($destination, '//') || str_contains($destination, '\\')) {
            $destination = route('home');
        }

        $request->session()->put('locale', $attributes['locale']);

        return redirect($destination);
    }
}
