<?php

namespace App\Services\Security;

use App\Models\User;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Str;

class TwoFactorService
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public function generateSecret(int $length = 32): string
    {
        $secret = '';
        for ($i = 0; $i < $length; $i++) {
            $secret .= self::ALPHABET[random_int(0, 31)];
        }

        return $secret;
    }

    /**
     * @return list<string>
     */
    public function generateRecoveryCodes(int $count = 8): array
    {
        $codes = [];
        for ($i = 0; $i < $count; $i++) {
            $codes[] = strtoupper(Str::random(5).'-'.Str::random(5));
        }

        return $codes;
    }

    public function getProvisioningUri(User $user, string $secret): string
    {
        $issuer = rawurlencode('ABSID Portal');
        $account = rawurlencode($user->email);

        return "otpauth://totp/{$issuer}:{$account}?secret={$secret}&issuer={$issuer}&digits=6&period=30";
    }

    public function getQrCodeSvg(User $user, string $secret): string
    {
        $options = new QROptions([
            'outputInterface' => QRMarkupSVG::class,
            'outputBase64' => false,
            'svgAddXmlHeader' => false,
            'eccLevel' => EccLevel::M,
            'scale' => 5,
        ]);

        return (new QRCode($options))->render($this->getProvisioningUri($user, $secret));
    }

    public function verifyCode(string $secret, string $code, int $window = 1): bool
    {
        $normalized = preg_replace('/\s+/', '', $code);
        if (! preg_match('/^\d{6}$/', (string) $normalized)) {
            return false;
        }

        $timeSlice = (int) floor(time() / 30);
        for ($i = -$window; $i <= $window; $i++) {
            if (hash_equals($this->getCode($secret, $timeSlice + $i), (string) $normalized)) {
                return true;
            }
        }

        return false;
    }

    public function verifyOrConsumeRecoveryCode(User $user, string $input): bool
    {
        if ($user->two_factor_secret && $this->verifyCode($user->two_factor_secret, $input)) {
            return true;
        }

        $codes = $user->two_factor_recovery_codes ?? [];
        $trimmed = strtoupper(trim($input));
        $matchedIndex = null;

        foreach ($codes as $idx => $storedCode) {
            if (is_string($storedCode) && hash_equals(strtoupper($storedCode), $trimmed)) {
                $matchedIndex = $idx;
                break;
            }
        }

        if ($matchedIndex !== null) {
            unset($codes[$matchedIndex]);
            $user->two_factor_recovery_codes = array_values($codes);
            $user->save();

            return true;
        }

        return false;
    }

    public function getCode(string $secret, int $timeSlice): string
    {
        $key = $this->base32Decode($secret);
        $time = pack('N*', 0).pack('N*', $timeSlice);
        $hash = hash_hmac('sha1', $time, $key, true);
        $offset = ord(substr($hash, -1)) & 0x0F;
        $truncated = unpack('N', substr($hash, $offset, 4))[1] & 0x7FFFFFFF;

        return str_pad((string) ($truncated % 1000000), 6, '0', STR_PAD_LEFT);
    }

    private function base32Decode(string $secret): string
    {
        $secret = strtoupper(preg_replace('/[^A-Z2-7]/', '', $secret) ?? '');
        $buffer = 0;
        $bitsLeft = 0;
        $output = '';

        for ($i = 0, $len = strlen($secret); $i < $len; $i++) {
            $val = strpos(self::ALPHABET, $secret[$i]);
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
