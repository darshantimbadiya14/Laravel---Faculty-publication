<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Accepts an ISSN, ISBN-10 or ISBN-13 (with or without hyphens) whose check digit is correct.
 */
class IssnOrIsbn implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! self::isValid($value)) {
            $fail('Enter a valid ISSN or ISBN. The check digit does not match.');
        }
    }

    public static function isValid(string $value): bool
    {
        if (! preg_match('/^[0-9-]+[0-9Xx]$/', $value)) {
            return false;
        }

        $code = strtoupper(str_replace('-', '', $value));

        return match (true) {
            (bool) preg_match('/^\d{7}[\dX]$/', $code), (bool) preg_match('/^\d{9}[\dX]$/', $code) => self::modulo11($code),
            (bool) preg_match('/^97[89]\d{10}$/', $code) => self::modulo10($code),
            default => false,
        };
    }

    private static function modulo11(string $code): bool
    {
        $length = strlen($code);
        $sum = 0;

        foreach (str_split($code) as $i => $character) {
            $sum += ($length - $i) * ($character === 'X' ? 10 : (int) $character);
        }

        return $sum % 11 === 0;
    }

    private static function modulo10(string $code): bool
    {
        $sum = 0;

        foreach (str_split($code) as $i => $digit) {
            $sum += (int) $digit * ($i % 2 === 0 ? 1 : 3);
        }

        return $sum % 10 === 0;
    }
}
