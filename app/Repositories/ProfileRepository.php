<?php

namespace App\Repositories;

use App\Models\Profile;
use App\Repositories\Contracts\IProfileRepository;

class ProfileRepository implements IProfileRepository
{
    public function create(array $data): Profile
    {
        return Profile::create($data);
    }

    public function findByUserId(string $userId): ?Profile
    {
        return Profile::where('user_id', $userId)->first();
    }

    public function update(string $userId, array $data): ?Profile
    {
        $profile = $this->findByUserId($userId);
        if ($profile) {
            $profile->update($data);
            return $profile->fresh();
        }
        return null;
    }
}