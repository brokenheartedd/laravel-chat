<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = User::where('id', '!=', Auth::id());
        
        if ($request->has('search') && $request->search) {
            $query->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('email', 'like', '%' . $request->search . '%');
        }
        
        $users = $query->limit(10)->get(['id', 'name', 'email', 'is_online', 'last_seen_at']);
        
        return response()->json($users);
    }

    public function updateOnlineStatus(Request $request): JsonResponse
    {
        $request->validate([
            'is_online' => 'required|boolean',
        ]);

        Auth::user()->update([
            'is_online' => $request->is_online,
            'last_seen_at' => $request->is_online ? now() : Auth::user()->last_seen_at,
        ]);

        return response()->json(['status' => 'success']);
    }
}