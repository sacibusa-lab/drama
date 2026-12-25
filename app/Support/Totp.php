<?php

namespace App\Support;

/**
 * RFC 6238 TOTP (SHA1, 6 digits, 30 second period) shared by the app API and the web login.
 */
class Totp
{
    public const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function secret(int $length = 16): string
    {
        $secret = '';
        for ($i = 0; $i < $length; $i++) {
            $secret .= self::ALPHABET[random_int(0, 31)];
        }

        return $secret;
    }

    public static function provisioningUri(string $issuer, string $label, string $secret): string
    {
        $issuer = rawurlencode($issuer);
        $label = rawurlencode($issuer.':'.$label);

        return 'otpauth://totp/'.$label.'?secret='.$secret.'&issuer='.$issuer.'&algorithm=SHA1&digits=6&period=30';
    }

    public static function verify(string $secret, string $code): bool
    {
        $code = trim($code);
        if (! preg_match('/^\d{6}$/', $code)) {
            return false;
        }
        $key = self::base32Decode($secret);
        if ($key === '') {
            return false;
        }
        $timeSlice = intdiv(time(), 30);
        foreach ([$timeSlice - 1, $timeSlice, $timeSlice + 1] as $slice) {
            if (hash_equals(self::codeAt($key, $slice), $code)) {
                return true;
            }
        }

        return false;
    }

    /** Current (or given time-slice) code for a secret — handy for tests and CLI tools. */
    public static function code(string $secret, ?int $slice = null): string
    {
        $key = self::base32Decode($secret);
        if ($key === '') {
            return '';
        }

        return self::codeAt($key, $slice ?? intdiv(time(), 30));
    }

    private static function codeAt(string $key, int $slice): string
    {
        $hash = hash_hmac('sha1', pack('N*', 0).pack('N*', $slice), $key, true);
        $offset = ord($hash[19]) & 0x0F;
        $value = ((ord($hash[$offset]) & 0x7F) << 24)
            | ((ord($hash[$offset + 1]) & 0xFF) << 16)
            | ((ord($hash[$offset + 2]) & 0xFF) << 8)
            | (ord($hash[$offset + 3]) & 0xFF);

        return str_pad((string) ($value % 1000000), 6, '0', STR_PAD_LEFT);
    }

    private static function base32Decode(string $secret): string
    {
        $bits = '';
        foreach (str_split(strtoupper($secret)) as $character) {
            $position = strpos(self::ALPHABET, $character);
            if ($position === false) {
                continue;
            }
            $bits .= str_pad(decbin($position), 5, '0', STR_PAD_LEFT);
        }
        $key = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $key .= chr(bindec($byte));
            }
        }

        return $key;
    }
}
