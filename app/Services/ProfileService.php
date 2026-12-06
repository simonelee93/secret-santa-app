<?php

namespace App\Services;

use App\Models\Exchange;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProfileService
{
    public function update(User $user, string $name, string $email): void
    {
        $user->fill(['name' => $name, 'email' => $email]);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();
    }

    public function delete(User $user): void
    {
        DB::transaction(function () use ($user) {
            $userId = $user->getAuthIdentifier();
            User::query()->whereKey($userId)->update(['updated_at' => now()]);

            if (Exchange::query()->where('owner_id', $userId)->exists()
                || Participant::query()->where('user_id', $userId)->exists()) {
                throw ValidationException::withMessages(['password' => 'Accounts linked to an exchange cannot be deleted.']);
            }

            $user->delete();
        }, 5);
    }
}
