<?php

namespace App\Services;

use App\Models\User;
use chillerlan\QRCode\QRCode;
use Illuminate\Support\Str;

/**
 * Pure-PHP RFC 6238 TOTP (Google/Microsoft Authenticator compatible) and recovery code manager for Admin 2FA.
 */
class TwoFactorService
{
    private const BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public function generateSecret(int $length = 16): string
    {
        $secret = '';
        $max = strlen(self::BASE32_ALPHABET) - 1;
        for ($i = 0; $i < $length; $i++) {
            $secret .= self::BASE32_ALPHABET[random_int(0, $max)];
        }

        return $secret;
    }

    public function getTotpCode(string $base32Secret, ?int $timestamp = null, int $period = 30, int $digits = 6): string
    {
        $secretKey = $this->base32Decode($base32Secret);
        $timeSlice = (int) floor(($timestamp ?? time()) / $period);
        $binaryTime = pack('N*', 0, $timeSlice);
        $hash = hash_hmac('sha1', $binaryTime, $secretKey, true);
        $offset = ord(substr($hash, -1)) & 0x0F;
        $truncated = (
            ((ord($hash[$offset]) & 0x7F) << 24) |
            ((ord($hash[$offset + 1]) & 0xFF) << 16) |
            ((ord($hash[$offset + 2]) & 0xFF) << 8) |
            (ord($hash[$offset + 3]) & 0xFF)
        );
        $otp = $truncated % (10 ** $digits);

        return str_pad((string) $otp, $digits, '0', STR_PAD_LEFT);
    }

    public function verifyCode(string $base32Secret, string $code, int $window = 1): bool
    {
        $clean = preg_replace('/\D+/', '', $code) ?? '';
        if (strlen($clean) !== 6) {
            return false;
        }

        $now = time();
        for ($step = -$window; $step <= $window; $step++) {
            $expected = $this->getTotpCode($base32Secret, $now + ($step * 30));
            if (hash_equals($expected, $clean)) {
                return true;
            }
        }

        return false;
    }

    public function otpauthUri(User $user, string $base32Secret, string $issuer = 'DeshiBazar Admin'): string
    {
        $label = rawurlencode($issuer.':'.$user->email);

        return 'otpauth://totp/'.$label.'?secret='.urlencode($base32Secret).'&issuer='.rawurlencode($issuer).'&algorithm=SHA1&digits=6&period=30';
    }

    public function qrSvgDataUri(string $otpauthUri): string
    {
        return (new QRCode)->render($otpauthUri);
    }

    /**
     * @return list<string>
     */
    public function generateRecoveryCodes(int $count = 8): array
    {
        $codes = [];
        for ($i = 0; $i < $count; $i++) {
            $codes[] = strtoupper(Str::random(4).'-'.Str::random(4));
        }

        return $codes;
    }

    private function base32Decode(string $input): string
    {
        $clean = strtoupper(preg_replace('/[^A-Z2-7]/', '', $input) ?? '');
        $buffer = 0;
        $bitsLeft = 0;
        $output = '';

        for ($i = 0, $len = strlen($clean); $i < $len; $i++) {
            $val = strpos(self::BASE32_ALPHABET, $clean[$i]);
            if ($val === false) {
                continue;
            }
            $buffer = ($buffer << 5) | $val;
            $bitsLeft += 5;
            if ($bitsLeft >= 8) {
                $bitsLeft -= 8;
                $output .= chr(($buffer >> $bitsLeft) & 0xFF);
            }
        }

        return $output;
    }
}
