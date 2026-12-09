<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\ApiProfileRequest;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController
{
    public function signup(ApiProfileRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['password'] = $this->passwordForHash($data['password']);

        try {
            return DB::transaction(fn () => $this->token(User::create($data), 201));
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'The email has already been taken.']);
        }
    }

    public function signin(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'min:4', 'max:50'],
            'password' => ['required', 'string', 'min:6', 'max:65536'],
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($this->passwordForHash($data['password']), $user->password)) {
            return response()->json(['status' => 'invalid', 'message' => 'Wrong email or password'], 401);
        }

        return $this->token($user);
    }

    public function signout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['status' => 'success']);
    }

    private function token(User $user, int $status = 200): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'token' => $user->createToken('kinotower-api')->plainTextToken,
            'id' => $user->id,
            'fio' => $user->fio,
        ], $status);
    }

    private function passwordForHash(string $password): string
    {
        // Bcrypt uses at most 72 bytes and cannot encode embedded NUL bytes.
        return strlen($password) > 72 || str_contains($password, "\0")
            ? base64_encode(hash('sha384', $password, true))
            : $password;
    }
}
