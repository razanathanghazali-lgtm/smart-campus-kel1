<?php

namespace App\Support;

final class NimNormalizer
{
    /**
     * Normalize an NIM/NIP to the campus standard format (BR-09):
     * strip spaces and punctuation, uppercase, and pad numeric NIMs
     * with leading zeros to the configured standard length.
     */
    public static function normalize(?string $value, ?int $length = null): ?string
    {
        if ($value === null) {
            return null;
        }

        // Remove all whitespace and punctuation (keep letters and digits).
        $clean = preg_replace('/[^A-Za-z0-9]/', '', trim($value));

        if ($clean === null || $clean === '') {
            return null;
        }

        $clean = strtoupper($clean);
        $length = $length ?? (int) config('campus.nim.normalized_length', 10);

        // Purely numeric NIMs are left-padded to the standard length.
        if (ctype_digit($clean) && strlen($clean) < $length) {
            $clean = str_pad($clean, $length, '0', STR_PAD_LEFT);
        }

        return substr($clean, 0, 30);
    }
}
