<?php

namespace App\Repositories\Contracts;

use App\Models\Profile;

interface IProfileRepository
{
    public function create(array $data): Profile;
    public function findByUserId(string $userId): ?Profile;
    public function update(string $userId, array $data): ?Profile;
}