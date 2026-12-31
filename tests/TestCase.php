<?php

namespace Tests;

use App\Models\User;
use App\Support\TwoFactor\TwoFactorSession;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Admin di test dianggap sudah lolos 2FA (seperti setelah login lengkap), supaya test fitur CMS
     * tidak perlu mengulang alur kode. Test 2FA memakai `actingAsWithoutTwoFactor()`.
     */
    public function actingAs(Authenticatable $user, $guard = null)
    {
        parent::actingAs($user, $guard);

        if ($user instanceof User && $user->isAdmin()) {
            if (! $user->hasTwoFactorEnabled()) {
                $user->forceFill([
                    'two_factor_secret' => 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP',
                    'two_factor_recovery_codes' => [],
                    'two_factor_confirmed_at' => now(),
                ])->save();
            }

            app(TwoFactorSession::class)->markPassed($user);
        }

        return $this;
    }

    public function actingAsWithoutTwoFactor(Authenticatable $user, ?string $guard = null): static
    {
        parent::actingAs($user, $guard);

        return $this;
    }
}
