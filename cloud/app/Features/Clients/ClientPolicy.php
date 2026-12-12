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

    /** An anonymised card has nothing left to edit. */
    public function update(User $user, Client $client): bool
    {
        return $this->view($user, $client) && ! $client->isAnonymised();
    }

    /** Delete, or anonymise when she has visits (GDPR erasure): whoever looks after the salon's clients. */
    public function delete(User $user, Client $client): bool
    {
        return $this->update($user, $client);
    }

    /** A client card may only be placed in a salon she works in (checked with the salon from the form). */
    public function assignSalon(User $user, int $salonId): bool
    {
        return $this->viewAny($user) && $user->canSeeSalon($salonId);
    }
}
