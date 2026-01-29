<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProfileController extends Controller
{
    private const USERNAME_REGEX = '/^[a-z][a-z0-9_]{2,19}$/i';

    public function update(Request $request)
    {
        $validated = $request->validate([
            'username' => [
                'required',
                'string',
                'max:50',
                'regex:'.self::USERNAME_REGEX,
                'unique:users,username,'.$request->user()->id,
            ],
        ]);

        $username = Str::lower($validated['username']);

        $user = $request->user();
        $user->username = $username;
        $user->save();

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'phone' => $user->phone,
                'email' => $user->email,
            ],
        ]);
    }
}

