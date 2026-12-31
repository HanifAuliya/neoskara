<?php

declare(strict_types=1);

namespace App\Actions\Admin\TwoFactor;

use App\Models\User;
use App\Support\TwoFactor\RecoveryCodes;

final class RegenerateRecoveryCodes
{
    public function __construct(private readonly RecoveryCodes $recoveryCodes) {}

    /** @return list<string> kode cadangan baru; semua kode lama langsung tidak berlaku */
    public function handle(User $user): array
    {
        $plain = $this->recoveryCodes->generate();

        $user->forceFill(['two_factor_recovery_codes' => $this->recoveryCodes->hashAll($plain)])->save();

        return $plain;
    }
}
