<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $currentUser = $request->user();

        $users = User::query()
            ->where('id', '!=', $currentUser->id)
            ->orderBy('name')
            ->get(['id', 'name', 'phone', 'email']);

        return response()->json([
            'users' => $users,
        ]);
    }

    public function search(Request $request)
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:1', 'max:50'],
        ]);

        $q = $validated['q'];
        $currentUser = $request->user();

        $users = User::query()
            ->where('id', '!=', $currentUser->id)
            ->when(! (bool) $currentUser->is_admin, function ($query) {
                $query->where('is_admin', false);
            })
            ->where(function ($query) use ($q) {
                $query
                    ->where('username', 'like', $q.'%')
                    ->orWhere('name', 'like', '%'.$q.'%');
            })
            ->orderByRaw("CASE WHEN username LIKE ? THEN 0 ELSE 1 END", [$q.'%'])
            ->orderBy('username')
            ->limit(25)
            ->get(['id', 'name', 'username', 'phone', 'email']);

        return response()->json(['users' => $users]);
    }
}
