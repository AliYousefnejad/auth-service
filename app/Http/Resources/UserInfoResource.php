<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Shows only the details that the user agreed to share with the application.
 *
 * @mixin User
 */
class UserInfoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'status' => $this->status(),
            'name' => $this->when($this->tokenCan('profile'), $this->name),
            'email' => $this->when($this->tokenCan('email'), $this->email),
            'email_verified' => $this->when($this->tokenCan('email'), $this->email_verified_at !== null),
            'phone' => $this->when($this->tokenCan('phone'), $this->phone),
            'phone_verified' => $this->when($this->tokenCan('phone'), $this->phone_verified_at !== null),
            'kyc_level' => $this->when($this->tokenCan('kyc'), $this->kyc_level),
        ];
    }
}
