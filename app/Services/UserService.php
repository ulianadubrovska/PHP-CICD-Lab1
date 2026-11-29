<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserService
{
    public function getPaginatedList(int $perPage = 10): LengthAwarePaginator
    {
        return User::query()
            ->withCount(['orders', 'reviews'])
            ->orderBy('name')
            ->paginate($perPage);
    }

    public function getUser(int $id): User
    {
        return User::findOrFail($id);
    }

    public function createUser(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            $data['password'] = Hash::make($data['password']);

            return User::create($data);
        });
    }

    public function updateUser(User $user, array $data): User
    {
        return DB::transaction(function () use ($user, $data): User {
            if (! empty($data['password'])) {
                $data['password'] = Hash::make($data['password']);
            } else {
                unset($data['password']);
            }

            $user->update($data);

            return $user->refresh();
        });
    }

    public function deleteUser(User $user): bool
    {
        return DB::transaction(function () use ($user): bool {
            $user = User::query()
                ->lockForUpdate()
                ->findOrFail($user->id);

            if (
                $user->orders()->exists()
                || $user->cart()->exists()
                || $user->reviews()->exists()
            ) {
                return false;
            }

            return (bool) $user->delete();
        });
    }
}
