<?php

namespace App\Services\Contracts;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface IUserService
{
    public function me();
    public function getMeWithInfo(): array;
    public function registerDemo(array $data): array;
    public function listUsers(
        array $filters = [], 
        ?int $perPage = null, 
        ?int $page = null, 
        ?string $keyword = null,
        ?string $sortField = null,
        string $sortOrder = 'asc'
    ): LengthAwarePaginator|Collection;
    public function findById(string $id): ?User;
    public function createUser(array $data): ?User;
    public function updateUser(string $id, array $data): ?User;
    public function deleteUser(string $id): bool;
}