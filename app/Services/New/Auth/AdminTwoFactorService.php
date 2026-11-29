<?php

namespace App\Services\New\Auth;

use App\Models\Admin;

/**
 * Time-based one-time passwords (RFC 6238, SHA-1, 6 digits, 30 seconds),
 * compatible with Google Authenticator, Microsoft Authenticator and similar apps.
 */
class AdminTwoFactorService
{
    public const SETTING_KEY = 'admin_two_factor_status';

    public const PENDING_LOGIN_SESSION_KEY = 'admin_two_factor_pending';

    public const SETUP_SECRET_SESSION_KEY = 'admin_two_factor_setup_secret';

    public const PENDING_LOGIN_TTL_SECONDS = 300;

    public const MAX_CODE_ATTEMPTS = 5;

    private const BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    private const SECRET_BYTES = 20;

    private const PERIOD_SECONDS = 30;

    private const DIGITS = 6;

    private const ALLOWED_DRIFT_STEPS = 1;

    public function isAvailable(): bool
    {
        return (bool) getWebConfig(name: self::SETTING_KEY);
    }

    public function isEnabledFor(?Admin $admin): bool
    {
        return $admin !== null && $admin->two_factor_enabled_at !== null && filled($admin->two_factor_secret);
    }

    public function requiresCode(?Admin $admin): bool
    {
        return $this->isAvailable() && $this->isEnabledFor($admin);
    }

    public function generateSecret(): string
    {
        return $this->base32Encode(random_bytes(self::SECRET_BYTES));
    }

    public function getOtpAuthUri(string $secret, string $accountName): string
    {
        $issuer = (string) (getWebConfig(name: 'company_name') ?: config('app.name'));

        return 'otpauth://totp/'.rawurlencode($issuer.':'.$accountName)
            .'?secret='.$secret
            .'&issuer='.rawurlencode($issuer)
            .'&digits='.self::DIGITS
            .'&period='.self::PERIOD_SECONDS;
    }

    public function verify(string $secret, ?string $code): bool
    {
        $code = preg_replace('/\s+/', '', (string) $code);

        if (! preg_match('/^\d{'.self::DIGITS.'}$/', $code)) {
            return false;
        }

        $step = intdiv(time(), self::PERIOD_SECONDS);

        for ($offset = -self::ALLOWED_DRIFT_STEPS; $offset <= self::ALLOWED_DRIFT_STEPS; $offset++) {
            if (hash_equals($this->codeAt($secret, $step + $offset), $code)) {
                return true;
            }
        }

        return false;
    }

    public function enable(Admin $admin, string $secret): void
    {
        $admin->forceFill(['two_factor_secret' => $secret, 'two_factor_enabled_at' => now()])->save();
    }

    public function disable(Admin $admin): void
    {
        $admin->forceFill(['two_factor_secret' => null, 'two_factor_enabled_at' => null])->save();
    }

    public function codeAt(string $secret, int $step): string
    {
        $hash = hash_hmac('sha1', pack('J', $step), $this->base32Decode($secret), true);
        $offset = ord($hash[strlen($hash) - 1]) & 0x0F;
        $value = ((ord($hash[$offset]) & 0x7F) << 24)
            | (ord($hash[$offset + 1]) << 16)
            | (ord($hash[$offset + 2]) << 8)
            | ord($hash[$offset + 3]);

        return str_pad((string) ($value % (10 ** self::DIGITS)), self::DIGITS, '0', STR_PAD_LEFT);
    }

    private function base32Encode(string $bytes): string
    {
        $bits = '';
        foreach (str_split($bytes) as $byte) {
            $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
        }

        $encoded = '';
        foreach (str_split($bits, 5) as $chunk) {
            $encoded .= self::BASE32_ALPHABET[bindec(str_pad($chunk, 5, '0'))];
        }

        return $encoded;
    }

    private function base32Decode(string $secret): string
    {
        $bits = '';
        foreach (str_split(strtoupper(rtrim($secret, '='))) as $char) {
            $index = strpos(self::BASE32_ALPHABET, $char);
            if ($index !== false) {
                $bits .= str_pad(decbin($index), 5, '0', STR_PAD_LEFT);
            }
        }

        $bytes = '';
        foreach (str_split($bits, 8) as $chunk) {
            if (strlen($chunk) === 8) {
                $bytes .= chr(bindec($chunk));
            }
        }

        return $bytes;
    }
}
