<?php

namespace App\Http\Controllers\Admin;

use App\Enums\KycLevel;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateKycRequest;
use App\Models\User;
use App\Service\Auth\KycService;
use Illuminate\Http\RedirectResponse;

class UserKycController extends Controller
{
    public function __construct(private KycService $kycService) {}

    public function update(UpdateKycRequest $request, User $user): RedirectResponse
    {
        $this->kycService->updateLevel(
            $request->user(),
            $user,
            $request->enum('kyc_level', KycLevel::class),
            $request->validated('note'),
        );

        return redirect()->route('admin.users.show', $user)->with('status', 'KYC level saved.');
    }
}
