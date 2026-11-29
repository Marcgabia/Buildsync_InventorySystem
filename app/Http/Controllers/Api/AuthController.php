<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\IntegrationResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /** POST /api/login {email, password} → Sanctum token */
    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return IntegrationResponse::error('Mali ang email o password', ['email' => ['Invalid credentials']], 422);
        }

        // F1: tanggihan kapag can_login = false (Suspended / Resigned / Terminated sa HR).
        if (! $user->can_login) {
            return IntegrationResponse::error('Hindi na aktibo ang account na ito', [
                'email' => ['Account disabled ('.($user->employment_status ?? 'inactive').')'],
            ], 403);
        }

        $token = $user->createToken('inv-frontend')->plainTextToken;

        return IntegrationResponse::ok(['token' => $token, 'user' => $this->userData($user)], 'Logged in');
    }

    public function me(Request $request)
    {
        return IntegrationResponse::ok($this->userData($request->user()));
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();

        return IntegrationResponse::ok(null, 'Logged out');
    }

    private function userData(User $user): array
    {
        return $user->only(['employee_no', 'name', 'email', 'role', 'employment_status', 'can_login']);
    }
}
