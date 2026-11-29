<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateClientProfileRequest;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        return view('client.profile', ['user' => $request->user()]);
    }

    public function update(UpdateClientProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $emailChanged = $user->email !== $request->validated('email');
        try {
            $user->update($request->safe()->only(['full_name', 'email', 'phone', 'address']));
        } catch (UniqueConstraintViolationException) {
            $user->refresh();
            throw ValidationException::withMessages(['email' => 'This email address is already in use.']);
        }
        if ($emailChanged) {
            $request->session()->regenerate();
        }

        return to_route('client.profile.show')->with('status', 'Profile updated.');
    }
}
