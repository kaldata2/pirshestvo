<?php

namespace App\Filament\Pages\Auth;

use App\Models\User;
use App\Support\TrustedDevices;
use Filament\Auth\MultiFactor\Contracts\MultiFactorAuthenticationProvider;
use Filament\Auth\MultiFactor\MultiFactorChallenge;
use Illuminate\Contracts\Auth\Authenticatable;

/** На запомнено устройство кодът не се иска. */
class TrustedChallenge extends MultiFactorChallenge
{
    public function getFirstEnabledProvider(Authenticatable $user): ?MultiFactorAuthenticationProvider
    {
        if ($user instanceof User && TrustedDevices::trusts($user)) {
            return null;
        }

        return parent::getFirstEnabledProvider($user);
    }
}
