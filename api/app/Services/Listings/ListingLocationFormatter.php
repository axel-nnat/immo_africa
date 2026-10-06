<?php

declare(strict_types=1);

namespace App\Services\Listings;

use Illuminate\Support\Str;

final class ListingLocationFormatter
{
    private const MAX_LENGTH = 140;

    public function format(?string $landmark, ?string $neighborhood, ?string $city): string
    {
        $landmark = $this->clean($landmark);
        $neighborhood = $this->clean($neighborhood);
        $city = $this->clean($city);

        $parts = [];
        if ($landmark !== '') {
            $parts[] = $landmark;
        }
        if ($neighborhood !== '' && ! $this->containsLocation($landmark, $neighborhood)) {
            $parts[] = $neighborhood;
        }
        if ($city !== '') {
            $parts[] = $city;
        }

        return $this->limit(implode(', ', $parts));
    }

    private function clean(?string $value): string
    {
        return preg_replace('/\s+/u', ' ', trim((string) $value)) ?? '';
    }

    private function containsLocation(string $landmark, string $neighborhood): bool
    {
        if ($landmark === '' || $neighborhood === '') {
            return false;
        }

        $haystack = mb_strtolower(Str::ascii($landmark));
        $needle = preg_quote(mb_strtolower(Str::ascii($neighborhood)), '/');

        return preg_match('/(?<![\p{L}\p{N}])'.$needle.'(?![\p{L}\p{N}])/u', $haystack) === 1;
    }

    private function limit(string $value): string
    {
        if (mb_strlen($value) <= self::MAX_LENGTH) {
            return $value;
        }

        $words = preg_split('/\s+/u', $value, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $result = '';

        foreach ($words as $word) {
            $candidate = $result === '' ? $word : $result.' '.$word;
            if (mb_strlen($candidate) > self::MAX_LENGTH) {
                break;
            }
            $result = $candidate;
        }

        return rtrim($result, " \t\n\r\0\x0B,");
    }
}
