<?php

namespace App\Http\Controllers;

use App\Models\Faculty;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rules\Password;

class FacultyLoginController extends Controller
{
    /** Create the faculty member's login, or set a new password for it. */
    public function __invoke(Request $request, Faculty $faculty): RedirectResponse
    {
        Gate::authorize('manageLogin', $faculty);

        $data = $request->validate([
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $user = $faculty->user ?? new User(['role' => 'faculty', 'faculty_id' => $faculty->id]);

        if (User::where('email', $faculty->email)->whereKeyNot($user->id)->exists()) {
            return back()->withErrors(['password' => 'Another user already logs in with this e-mail address.']);
        }

        $user->fill(['name' => $faculty->name, 'email' => $faculty->email, 'password' => $data['password']])->save();

        return back()->with('success', "Login saved. {$faculty->name} can sign in with {$faculty->email}.");
    }
}
