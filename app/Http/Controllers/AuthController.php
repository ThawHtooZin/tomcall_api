<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    private const MYANMAR_PHONE_REGEX = '/^\+95\d{7,12}$/';

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => [
                'required',
                'string',
                'max:30',
                'regex:'.self::MYANMAR_PHONE_REGEX,
                'unique:users,phone',
            ],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $username = $this->generateUniqueUsername($validated['name']);

        $user = User::create([
            'name' => $validated['name'],
            'username' => $username,
            'phone' => $validated['phone'],
            'email' => $validated['email'] ?? null,
            'password' => $validated['password'],
        ]);

        $token = $this->issueToken($user);

        return response()->json([
            'token' => $token,
            'user' => $this->userPayload($user),
        ], 201);
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'phone' => [
                'required',
                'string',
                'max:30',
                'regex:'.self::MYANMAR_PHONE_REGEX,
            ],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('phone', $validated['phone'])->first();

        $passwordOk = $user && Hash::check($validated['password'], $user->password);

        // Log login attempts only (not every endpoint).
        try {
            ActivityLog::create([
                'user_id' => $passwordOk ? $user->id : null,
                'method' => 'POST',
                'path' => 'api/login',
                'route_name' => null,
                'status_code' => $passwordOk ? 200 : 401,
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'duration_ms' => null,
                'query_params' => null,
                'request_body' => ['phone' => $validated['phone']],
            ]);
        } catch (\Throwable $e) {
            report($e);
        }

        if (!$passwordOk) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        $token = $this->issueToken($user);

        return response()->json([
            'token' => $token,
            'user' => $this->userPayload($user),
        ]);
    }

    public function me(Request $request)
    {
        return response()->json([
            'user' => $this->userPayload($request->user()),
        ]);
    }

    private function issueToken(User $user): string
    {
        $plainToken = Str::random(40);
        $user->api_token = hash('sha256', $plainToken);
        $user->save();

        return $plainToken;
    }

    private function userPayload(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'phone' => $user->phone,
            'email' => $user->email,
        ];
    }

    private function generateUniqueUsername(string $name): string
    {
        $base = Str::of($name)
            ->lower()
            ->replaceMatches('/[^a-z0-9_]+/', '_')
            ->trim('_')
            ->toString();

        if ($base === '') {
            $base = 'user';
        }

        // Ensure starts with letter (Telegram-like)
        if (!preg_match('/^[a-z]/', $base)) {
            $base = 'u_'.$base;
        }

        $base = substr($base, 0, 16); // leave room for suffix
        $candidate = $base;
        $i = 0;

        while (User::where('username', $candidate)->exists()) {
            $i++;
            $suffix = (string) $i;
            $candidate = substr($base, 0, max(1, 20 - 1 - strlen($suffix))).'_'.$suffix;
        }

        return $candidate;
    }
}
