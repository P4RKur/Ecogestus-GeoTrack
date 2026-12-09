<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['required', 'string', 'max:120'],
            'device_id' => ['required', 'string', 'max:64'],
        ]);

        $user = User::where('email', strtolower($data['email']))->first();

        // Sem utilizador compara-se com um hash fictício: o tempo de resposta não revela que emails existem.
        $passwordOk = Hash::check($data['password'], $user?->password ?? self::dummyHash());

        if (! $user || ! $passwordOk || ! $user->is_active) {
            AuditLogger::log('auth.login_failed', $user, user: $user, deviceId: $data['device_id'],
                changes: ['email' => strtolower($data['email'])]);

            throw ValidationException::withMessages(['email' => 'Credenciais inválidas.']);
        }

        // Um token por dispositivo: novo login no mesmo dispositivo substitui o anterior.
        $user->tokens()->where('name', 'device:'.$data['device_id'])->delete();
        $token = $user->createToken('device:'.$data['device_id'], ['sync'])->plainTextToken;

        AuditLogger::log('auth.login', $user, user: $user, deviceId: $data['device_id'],
            changes: ['device_name' => $data['device_name']]);

        return response()->json([
            'token' => $token,
            'user' => new UserResource($user),
        ]);
    }

    private static function dummyHash(): string
    {
        static $hash;

        return $hash ??= Hash::make('geotrack-utilizador-inexistente');
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    /** Trocar a palavra-passe (obrigatório quando foi definida por um administrador). */
    public function changePassword(Request $request): UserResource
    {
        $user = $request->user();
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if (! Hash::check($data['current_password'], $user->password)) {
            throw ValidationException::withMessages(['current_password' => 'A palavra-passe atual não está certa.']);
        }
        if (Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['password' => 'Tem de ser diferente da palavra-passe atual.']);
        }

        $user->update(['password' => $data['password'], 'must_change_password' => false]);
        AuditLogger::log('user.password_changed', $user, user: $user, changes: ['via' => 'app']);

        return new UserResource($user);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['ok' => true]);
    }
}
