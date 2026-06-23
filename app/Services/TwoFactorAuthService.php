<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorAuthService
{
    protected Google2FA $google2fa;

    public function __construct()
    {
        $this->google2fa = app('pragmarx.google2fa');
    }

    public function generateSecretKey(): string
    {
        return $this->google2fa->generateSecretKey();
    }

    public function generateQrCodeUrl(string $email, string $secret): string
    {
        $appName = config('app.name', 'ViaNet');
        return $this->google2fa->getQRCodeUrl($appName, $email, $secret);
    }

    public function verifyCode(string $secret, string $code): bool
    {
        return $this->google2fa->verifyKey($secret, $code);
    }

    public function enableTwoFactor(User $user): bool
    {
        $secret = $this->generateSecretKey();
        
        $user->update([
            'two_factor_secret' => encrypt($secret),
        ]);

        return true;
    }

    public function disableTwoFactor(User $user): bool
    {
        $user->update([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ]);

        return true;
    }

    public function confirmTwoFactor(User $user, string $code): bool
    {
        if (! $user->two_factor_secret) {
            return false;
        }

        $secret = decrypt($user->two_factor_secret);

        if ($this->verifyCode($secret, $code)) {
            $user->update(['two_factor_confirmed_at' => now()]);
            return true;
        }

        return false;
    }

    public function generateRecoveryCodes(User $user): array
    {
        $codes = [];
        
        for ($i = 0; $i < 8; $i++) {
            $codes[] = strtoupper(bin2hex(random_bytes(4)));
        }

        $user->update([
            'two_factor_recovery_codes' => encrypt(json_encode($codes)),
        ]);

        return $codes;
    }

    public function verifyRecoveryCode(User $user, string $code): bool
    {
        if (! $user->two_factor_recovery_codes) {
            return false;
        }

        $codes = json_decode(decrypt($user->two_factor_recovery_codes), true);

        if (in_array(strtoupper($code), $codes)) {
            // Remove used code
            $codes = array_filter($codes, fn ($c) => strtoupper($c) !== strtoupper($code));
            
            $user->update([
                'two_factor_recovery_codes' => encrypt(json_encode(array_values($codes))),
            ]);

            return true;
        }

        return false;
    }

    public function hasValidRecoveryCodes(User $user): bool
    {
        if (! $user->two_factor_recovery_codes) {
            return false;
        }

        $codes = json_decode(decrypt($user->two_factor_recovery_codes), true);
        return count($codes) > 0;
    }

    public function isEnabled(User $user): bool
    {
        return ! is_null($user->two_factor_secret) && ! is_null($user->two_factor_confirmed_at);
    }
}
