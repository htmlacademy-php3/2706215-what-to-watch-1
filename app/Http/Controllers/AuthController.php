<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Responses\AuthResponse;
use App\Http\Responses\SuccessResponse;
use App\Models\User;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class AuthController extends Controller
{
    /**
     * User registration.
     */
    public function register(RegisterRequest $request): Responsable
    {
        $userData = $request->safe()->except(['file']);
        $avatarPath = null;

        try {
            $avatarFile = $request->file('file');

            if ($avatarFile instanceof UploadedFile) {
                $avatarPath = $avatarFile->store('avatars', 'public');

                abort_if($avatarPath === false, 500, 'Не удалось сохранить аватар.');

                $userData['avatar'] = Storage::disk('public')->url($avatarPath);
            }

            $token = DB::transaction(function () use ($userData): string {
                $user = User::query()->create($userData);

                return $user->createToken('auth-token')->plainTextToken;
            });
        } catch (Throwable $exception) {
            if (is_string($avatarPath)) {
                Storage::disk('public')->delete($avatarPath);
            }

            throw $exception;
        }

        return new SuccessResponse(['token' => $token]);
    }

    /**
     * User login.
     */
    public function login(LoginRequest $request): Responsable
    {
        if (!Auth::attempt($request->validated())) {
            return new AuthResponse(message: 'Неверный email или пароль.');
        }

        $user = $this->authenticatedUser($request);

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        $token = $user->createToken('auth-token');

        return new SuccessResponse(['token' => $token->plainTextToken]);
    }

    /**
     * User logout.
     */
    public function logout(Request $request): Responsable
    {
        $this->authenticatedUser($request)->tokens()->delete();

        if ($request->hasSession()) {
            Auth::guard('web')->logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return new SuccessResponse([]);
    }
}
