<?php

namespace App\Http\Controllers;

use App\Http\Middleware\JwtAuth;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class LoginController extends Controller
{
    public function __invoke(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);

        $user = User::where('email', $data['email'])->first();
        abort_unless($user && Hash::check($data['password'], $user->password), 401, 'Invalid credentials.');

        return ['token' => JwtAuth::issue($user), 'token_type' => 'Bearer', 'expires_in' => 86400];
    }
}
