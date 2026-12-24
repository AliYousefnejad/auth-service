<?php

namespace App\Models;

use Illuminate\Contracts\Auth\Authenticatable;
use Laravel\Passport\Client;

class OAuthClient extends Client
{
    /**
     * Skip the consent page for our own applications. Public clients, such as
     * mobile apps, always ask, because they cannot prove their identity.
     *
     * @param  array<int, mixed>  $scopes
     */
    public function skipsAuthorization(Authenticatable $user, array $scopes): bool
    {
        return $this->firstParty() && $this->confidential();
    }
}
