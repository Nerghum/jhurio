<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    /**
     * User Login (supports email, username, or phone)
     */
    public function login(Request $request): JsonResponse
    {
        $identifier = trim((string) ($request->input('login') ?? $request->input('email') ?? $request->input('username') ?? $request->input('phone') ?? ''));
        $password = (string) $request->input('password', '');

        if ($identifier === '' || $password === '') {
            return response()->json([
                'success' => false,
                'message' => 'Username, email or phone and password are required.',
            ], 422);
        }

        // Search user by email, phone, or name (username)
        $user = User::where('email', $identifier)
            ->orWhere('phone', $identifier)
            ->orWhere('name', $identifier)
            ->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid username, email or password.',
            ], 401);
        }

        // Return user profile data
        return response()->json([
            'success' => true,
            'message' => 'Logged in successfully.',
            'token' => 'usr_'.Str::random(40),
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email ?? '',
                'phone' => $user->phone ?? '',
                'role' => $user->role ?? 'customer',
            ],
        ]);
    }

    /**
     * User Registration
     */
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:25',
            'email' => 'nullable|email|max:255',
            'password' => 'required|string|min:6',
        ]);

        $existing = User::where('phone', $validated['phone'])
            ->when(! empty($validated['email']), function ($q) use ($validated) {
                return $q->orWhere('email', $validated['email']);
            })
            ->first();

        if ($existing) {
            return response()->json([
                'success' => false,
                'message' => 'An account with this phone number or email already exists.',
            ], 422);
        }

        $user = User::create([
            'name' => $validated['name'],
            'phone' => $validated['phone'],
            'email' => $validated['email'] ?? null,
            'password' => Hash::make($validated['password']),
            'role' => 'customer',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Account created successfully.',
            'token' => 'usr_'.Str::random(40),
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email ?? '',
                'phone' => $user->phone ?? '',
                'role' => $user->role ?? 'customer',
            ],
        ]);
    }
}
