<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateUserRequest;
use App\Http\Responses\SuccessResponse;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class UserController extends Controller
{
    /**
     * Show the current user's profile.
     */
    public function show(Request $request): Responsable
    {
        $user = $request->user();

        return new SuccessResponse([
            'name' => $user->name,
            'email' => $user->email,
            'avatar' => $user->avatar,
            'role' => $user->role?->name,
        ]);
    }

    /**
     * Update the current user's profile.
     */
    public function update(UpdateUserRequest $request): Responsable
    {
        $user = $request->user();
        $userData = $request->safe()->except(['file']);
        $avatarPath = null;

        try {
            if ($request->hasFile('file')) {
                $avatarPath = $request->file('file')->store('avatars', 'public');

                abort_if($avatarPath === false, 500, 'Не удалось сохранить аватар.');

                $userData['avatar'] = Storage::disk('public')->url($avatarPath);
            }

            DB::transaction(fn (): bool => $user->update($userData));
        } catch (Throwable $exception) {
            if (is_string($avatarPath)) {
                Storage::disk('public')->delete($avatarPath);
            }

            throw $exception;
        }

        return $this->show($request);
    }
}
