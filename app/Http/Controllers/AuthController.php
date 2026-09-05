<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Http\Requests\LoginUserRequest;
use App\Http\Requests\RegisterUserRequest;
use App\Models\User;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
    public function register(RegisterUserRequest $request)
    {
        $validated = $request->validated();

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => bcrypt($validated['password']),
        ]);

        return response()->noContent(201);
    }

    public function login(LoginUserRequest $request)
    {
        $credentials = $request->only('email', 'password');

        if (Auth::attempt($credentials)) {
            $user = auth()->user();
            $token = $user->createToken('auth_token')->plainTextToken;

            return response()->json(['access_token' => $token, 'token_type' => 'Bearer'], 201);
        }

        return response()->noContent(401);
    }

    public function verifyGoogleToken(Request $request)
    {
        // Valida se o token foi enviado
        $request->validate([
            'token' => 'required|string',
        ]);

        try {
            // O Socialite valida o token do Next.js direto com o Google de forma "stateless"
            $googleUser = Socialite::driver('google')->stateless()->userFromToken($request->token);

            // Verifica se o usuário já existe ou cria um novo
            $user = User::updateOrCreate(
                ['email' => $googleUser->email],
                [
                    'name' => $googleUser->name,
                    'google_id' => $googleUser->id,
                ]
            );

            // Gera o Token de API do Laravel Sanctum para este usuário
            $apiToken = $user->createToken('auth_token')->plainTextToken;

            // Retorna o token da SUA API para o Next.js no formato JSON
            return response()->json([
                'success' => true,
                'access_token' => $apiToken,
                'user' => $user
            ]);

        } catch (\Exception $e) {
            // Se o token do Google for inválido ou estiver expirado
            return response()->json([
                'success' => false,
                'message' => 'Token do Google inválido ou expirado.'
            ], 401);
        }
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent(204);
    }

    public function sendChangePassword(Request $request)
    {
        
    }
}
