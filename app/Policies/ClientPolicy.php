<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Client;
use App\Models\User;

final class ClientPolicy
{
    public function view(User $user, Client $client): bool
    {
        $companyId = $user->currentCompany()?->id;

        return $client->company_id === null || $client->company_id === $companyId;
    }

    public function update(User $user, Client $client): bool
    {
        $companyId = $user->currentCompany()?->id;

        return $client->company_id === null || $client->company_id === $companyId;
    }

    public function delete(User $user, Client $client): bool
    {
        $companyId = $user->currentCompany()?->id;

        return $client->company_id === null || $client->company_id === $companyId;
    }
}

