<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class StudentPasswordController extends Controller
{
    public function edit(Request $request)
    {
        abort_unless($request->user()->must_change_password, 404);

        return view('auth.change-password');
    }

    public function update(Request $request)
    {
        abort_unless($request->user()->must_change_password, 404);
        $data = $request->validate([
            'password' => ['required', 'string', 'min:12', 'max:72', 'confirmed'],
        ]);
        if (Hash::check($data['password'], $request->user()->password)) {
            throw ValidationException::withMessages(['password' => 'Choose a new password different from the temporary password.']);
        }

        $user = $request->user();
        $user->password = $data['password'];
        $user->must_change_password = false;
        $user->save();

        return redirect()->route('dashboard')->with('status', 'Your password has been changed.');
    }
}
