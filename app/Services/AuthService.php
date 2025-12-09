<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Exception;
use Illuminate\Support\Facades\Hash;

final class AuthService
{
    public function __construct() {}

    public function register($data)
    {
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        $token = auth()->login($user);

        return [
            'user' => $user,
            'token' => $token,
        ];
    }

    public function login($request)
    {
        $credentials = $request->only('email', 'password');

        if (! $token = auth()->attempt($credentials)) {
            throw new Exception(__('Invalid credentials'));
        }

        $user = auth()->user();

        return [
            'user' => $user,
            'token' => $token,
        ];
    }

    public function logout()
    {
        auth()->logout();

        return true;
    }
}
