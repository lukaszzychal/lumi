<?php

declare(strict_types=1);

namespace App\Features\Clients;

use App\Models\Client;
use App\Models\User;

final class ClientPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role?->managesFrontDesk() === true;
    }

    public function view(User $user, Client $client): bool
    {
        return $this->viewAny($user) && $user->canSeeSalon($client->salon_id);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Client $client): bool
    {
        return $this->view($user, $client);
    }
}
