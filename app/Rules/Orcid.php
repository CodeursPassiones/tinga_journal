<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Identifiant ORCID : 0000-0000-0000-000X, avec somme de contrôle (ISO 7064 mod 11-2). */
class Orcid implements ValidationRule
{
    public static function normalize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $value = trim($value);
        $value = preg_replace('#^https?://(www\.)?orcid\.org/#i', '', $value);

        return strtoupper($value);
    }

    public static function isValid(string $value): bool
    {
        if (! preg_match('/^\d{4}-\d{4}-\d{4}-\d{3}[\dX]$/', $value)) {
            return false;
        }
        $digits = str_replace('-', '', $value);
        $total = 0;
        for ($i = 0; $i < 15; $i++) {
            $total = ($total + (int) $digits[$i]) * 2;
        }
        $check = (12 - ($total % 11)) % 11;

        return $digits[15] === ($check === 10 ? 'X' : (string) $check);
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! self::isValid($value)) {
            $fail('L\'identifiant ORCID n\'est pas valide (format attendu : 0000-0002-1825-0097).');
        }
    }
}
