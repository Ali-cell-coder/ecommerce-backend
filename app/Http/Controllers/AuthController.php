<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\User;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\AdminLoginRequest;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function register(RegisterRequest $request)
    {
        $validated = $request->validated();

        $user = User::create([
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'password' => Hash::make($validated['password']),
        ]);

        return response()->json([
            'message' => 'User registered successfully.',
            'user' => $user,
        ], 201);
    }

    public function login(LoginRequest $request)
    {
        $credentials = $request->validated();

        $user = User::where('email', $credentials['email'])->first();

        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            return response()->json([
                'message' => 'Invalid credentials',
            ], 401);
        }

        $cartId = $credentials['cart_id'] ?? $request->input('cart_id');

        if ($cartId !== null && $cartId !== '') {
            try {
                DB::transaction(function () use ($user, $cartId) {
                    $cart = Cart::query()
                        ->whereKey($cartId)
                        ->whereNull('user_id')
                        ->lockForUpdate()
                        ->firstOrFail();

                    $cart->claimFor($user);
                });
            } catch (AuthorizationException|ModelNotFoundException) {
                return response()->json([
                    'message' => 'Unauthorized',
                ], 403);
            }

            $user->unsetRelation('cart');
        }

        $token = $user->createToken('auth-token')->plainTextToken;

        return response()->json([
            'message' => 'Login successful',
            'user' => $user,
            'token' => $token,
        ]);
    }

    public function adminLogin(AdminLoginRequest $request)
{
    $credentials = $request->validated();

    $user = User::where('email', $credentials['email'])->first();

    if (!$user || !Hash::check($credentials['password'], $user->password)) {
        return response()->json([
            'message' => 'Invalid credentials',
        ], 401);
    }

    if (!$user->is_admin) {
        return response()->json([
            'message' => 'Unauthorized',
        ], 403);
    }

    $token = $user->createToken('admin-token')->plainTextToken;

    return response()->json([
        'message' => 'Admin login successful',
        'user' => $user,
        'token' => $token,
    ]);
}
}