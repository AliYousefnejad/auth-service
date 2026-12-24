<?php

namespace App\Http\Resources;

use App\Enums\Permission;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class CurrentUserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'email_verified' => $this->email_verified_at !== null,
            'phone' => $this->phone,
            'phone_verified' => $this->phone_verified_at !== null,
            'two_factor_enabled' => $this->hasTwoFactorEnabled(),
            'status' => $this->status(),
            'kyc_level' => $this->kyc_level,
            'permissions' => array_values(array_filter(
                Permission::cases(),
                fn (Permission $permission): bool => $this->hasPermission($permission),
            )),
        ];
    }
}
