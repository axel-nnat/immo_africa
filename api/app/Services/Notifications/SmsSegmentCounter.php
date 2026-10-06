<?php

declare(strict_types=1);

namespace App\Services\Notifications;

final class SmsSegmentCounter
{
    private const GSM_7_BASIC =
        "@£\$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ"
        ." !\"#¤%&'()*+,-./0123456789:;<=>?¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà";

    private const GSM_7_EXTENDED = ['^', '{', '}', '\\', '[', '~', ']', '|', '€'];

    /**
     * @return array{encoding: 'GSM-7'|'UCS-2', units: int, segments: int}
     */
    public function analyze(string $message): array
    {
        $characters = mb_str_split($message);
        $isGsm7 = true;
        $gsmUnits = 0;

        foreach ($characters as $character) {
            if (str_contains(self::GSM_7_BASIC, $character)) {
                $gsmUnits++;
            } elseif (in_array($character, self::GSM_7_EXTENDED, true)) {
                $gsmUnits += 2;
            } else {
                $isGsm7 = false;
                break;
            }
        }

        if ($isGsm7) {
            return [
                'encoding' => 'GSM-7',
                'units' => $gsmUnits,
                'segments' => $gsmUnits === 0 ? 0 : ($gsmUnits <= 160 ? 1 : (int) ceil($gsmUnits / 153)),
            ];
        }

        $ucs2Units = strlen(mb_convert_encoding($message, 'UTF-16BE', 'UTF-8')) / 2;

        return [
            'encoding' => 'UCS-2',
            'units' => $ucs2Units,
            'segments' => $ucs2Units === 0 ? 0 : ($ucs2Units <= 70 ? 1 : (int) ceil($ucs2Units / 67)),
        ];
    }

    public function countSegments(string $message): int
    {
        return $this->analyze($message)['segments'];
    }

    public function truncateToSingleSegment(string $message): string
    {
        $analysis = $this->analyze($message);
        if ($analysis['segments'] <= 1) {
            return $message;
        }

        $suffix = $analysis['encoding'] === 'GSM-7' ? '...' : '…';
        $maxUnits = $analysis['encoding'] === 'GSM-7' ? 160 : 70;
        $suffixUnits = $analysis['encoding'] === 'GSM-7' ? 3 : 1;
        $units = 0;
        $prefix = '';

        foreach (mb_str_split($message) as $character) {
            $characterUnits = $analysis['encoding'] === 'GSM-7'
                ? (in_array($character, self::GSM_7_EXTENDED, true) ? 2 : 1)
                : strlen(mb_convert_encoding($character, 'UTF-16BE', 'UTF-8')) / 2;

            if ($units + $characterUnits + $suffixUnits > $maxUnits) {
                break;
            }
            $prefix .= $character;
            $units += $characterUnits;
        }

        $wordBoundary = mb_strrpos($prefix, ' ');
        if ($wordBoundary !== false && $wordBoundary > 0) {
            $prefix = mb_substr($prefix, 0, $wordBoundary);
        }

        return rtrim($prefix).$suffix;
    }
}
