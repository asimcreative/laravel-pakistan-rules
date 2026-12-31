<?php

declare(strict_types=1);

namespace AsimCreative\PakistanRules;

/**
 * Framework-free helpers for validating, normalising and formatting
 * Pakistani identifiers. Every method accepts untrusted input and never throws.
 */
final class Pakistan
{
    public const MOBILE_E164 = 'e164';          // +923001234567

    public const MOBILE_LOCAL = 'local';        // 0300-1234567

    public const MOBILE_INTERNATIONAL = 'international'; // +92 300 1234567

    /*
    |--------------------------------------------------------------------------
    | CNIC (Computerised National Identity Card)
    |--------------------------------------------------------------------------
    | 13 digits, written as XXXXX-XXXXXXX-X. Dashes are optional, but when
    | used they must sit in both standard positions.
    */

    public static function isValidCnic(mixed $value): bool
    {
        $input = self::input($value);

        return $input !== null && preg_match('/^[1-9]\d{4}(-?)\d{7}\1\d$/', trim($input)) === 1;
    }

    /** Returns the CNIC as XXXXX-XXXXXXX-X, or null when it is not valid. */
    public static function formatCnic(mixed $value): ?string
    {
        if (! self::isValidCnic($value)) {
            return null;
        }

        $digits = self::digits((string) self::input($value));

        return substr($digits, 0, 5).'-'.substr($digits, 5, 7).'-'.substr($digits, 12, 1);
    }

    /** Returns the 13 CNIC digits without dashes, or null when it is not valid. */
    public static function normalizeCnic(mixed $value): ?string
    {
        return self::isValidCnic($value) ? self::digits((string) self::input($value)) : null;
    }

    /**
     * NADRA encodes gender in the last digit: odd for male, even for female.
     * Returns 'male', 'female' or null when the CNIC is not valid.
     */
    public static function cnicGender(mixed $value): ?string
    {
        $digits = self::normalizeCnic($value);

        if ($digits === null) {
            return null;
        }

        return ((int) substr($digits, -1)) % 2 === 1 ? 'male' : 'female';
    }

    /*
    |--------------------------------------------------------------------------
    | Mobile numbers
    |--------------------------------------------------------------------------
    | Accepts the ways people actually type them: 03001234567, 0300-1234567,
    | 0300 1234567, +92 300 1234567, 923001234567, 00923001234567 and, after
    | a country code, the trunk zero in brackets: +92 (0)300 1234567.
    */

    /** Returns the number in E.164 form (+923001234567), or null when it is not valid. */
    public static function normalizeMobile(mixed $value): ?string
    {
        $input = self::input($value);

        if ($input === null) {
            return null;
        }

        $compact = preg_replace('/[\s\-.]+/', '', trim($input));

        // Brackets must come in non-empty, non-nested pairs, as in
        // "(0300) 1234567". A stray "(" or ")" means the number was mistyped.
        if (preg_match('/^[^()]*(?:\([^()]+\)[^()]*)*$/', (string) $compact) !== 1) {
            return null;
        }

        // "+92 (0)300 1234567": the bracketed trunk zero is dropped when
        // dialling from abroad, so remove it after a country code.
        $compact = preg_replace('/^(\+92|0092|92)\(0\)/', '$1', (string) $compact);
        $compact = str_replace(['(', ')'], '', (string) $compact);

        if (preg_match('/^(?:\+92|0092|92|0)(3\d{9})$/', $compact, $m) !== 1) {
            return null;
        }

        return '+92'.$m[1];
    }

    public static function isValidMobile(mixed $value): bool
    {
        return self::normalizeMobile($value) !== null;
    }

    /**
     * Formats a valid mobile number in one of the MOBILE_* styles.
     * Returns null when the number is not valid.
     */
    public static function formatMobile(mixed $value, string $style = self::MOBILE_E164): ?string
    {
        $e164 = self::normalizeMobile($value);

        if ($e164 === null) {
            return null;
        }

        $national = substr($e164, 3); // 3001234567

        return match ($style) {
            self::MOBILE_LOCAL => '0'.substr($national, 0, 3).'-'.substr($national, 3),
            self::MOBILE_INTERNATIONAL => '+92 '.substr($national, 0, 3).' '.substr($national, 3),
            default => $e164,
        };
    }

    /*
    |--------------------------------------------------------------------------
    | IBAN
    |--------------------------------------------------------------------------
    | Pakistani IBANs are 24 characters: PK, 2 check digits, a 4-letter bank
    | code and a 16-character account number of letters or digits
    | (PK2!n4!a16!c in the SWIFT IBAN registry). The check digits are
    | verified with the ISO 13616 mod-97 algorithm.
    */

    public static function isValidIban(mixed $value): bool
    {
        $iban = self::compactIban($value);

        if ($iban === null || preg_match('/^PK\d{2}[A-Z]{4}[A-Z0-9]{16}$/', $iban) !== 1) {
            return false;
        }

        return self::ibanChecksum($iban) === 1;
    }

    /** Returns the IBAN in groups of four (PK36 SCBL 0000 ...), or null when it is not valid. */
    public static function formatIban(mixed $value): ?string
    {
        if (! self::isValidIban($value)) {
            return null;
        }

        return implode(' ', str_split((string) self::compactIban($value), 4));
    }

    /** Returns the IBAN uppercased without spaces, or null when it is not valid. */
    public static function normalizeIban(mixed $value): ?string
    {
        return self::isValidIban($value) ? self::compactIban($value) : null;
    }

    /** Returns the 4-letter bank code (for example SCBL), or null when the IBAN is not valid. */
    public static function ibanBankCode(mixed $value): ?string
    {
        $iban = self::normalizeIban($value);

        return $iban === null ? null : substr($iban, 4, 4);
    }

    /*
    |--------------------------------------------------------------------------
    | NTN (National Tax Number) and postal codes
    |--------------------------------------------------------------------------
    */

    /**
     * A company/AOP NTN: 7 digits and one more digit, written as 1234567-8.
     * Only the format is checked: the last digit is not verified against the
     * first seven.
     */
    public static function isValidNtn(mixed $value): bool
    {
        $input = self::input($value);

        return $input !== null && preg_match('/^\d{7}-?\d$/', trim($input)) === 1;
    }

    /** Returns the NTN as 1234567-8, or null when it is not valid. */
    public static function formatNtn(mixed $value): ?string
    {
        $digits = self::normalizeNtn($value);

        return $digits === null ? null : substr($digits, 0, 7).'-'.substr($digits, 7);
    }

    /** Returns the 8 NTN digits without the dash, or null when it is not valid. */
    public static function normalizeNtn(mixed $value): ?string
    {
        return self::isValidNtn($value) ? self::digits((string) self::input($value)) : null;
    }

    /** Pakistan Post codes are 5 digits, for example 74200 (Karachi) or 44000 (Islamabad). */
    public static function isValidPostalCode(mixed $value): bool
    {
        $input = self::input($value);

        return $input !== null && preg_match('/^[1-9]\d{4}$/', trim($input)) === 1;
    }

    /*
    |--------------------------------------------------------------------------
    | Internals
    |--------------------------------------------------------------------------
    */

    /** Eastern Arabic (U+0660-U+0669) and Urdu/Persian (U+06F0-U+06F9) digits, as typed on Arabic and Urdu keyboards. */
    private const LOCAL_DIGITS = [
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
        '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
        '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
    ];

    /**
     * Invisible formatting characters that copy and paste carries along,
     * mostly from right-to-left text such as Urdu: zero-width space, joiners
     * and direction marks (U+200B-U+200F), embeddings and overrides
     * (U+202A-U+202E), the word joiner (U+2060), isolates (U+2066-U+2069),
     * the Arabic letter mark (U+061C) and the byte order mark (U+FEFF).
     */
    private const INVISIBLE = '/[\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2060}\x{2066}-\x{2069}\x{061C}\x{FEFF}]/u';

    /** Non-breaking, narrow, thin, ideographic and every other Unicode space separator. */
    private const UNICODE_SPACE = '/\p{Zs}/u';

    /**
     * Returns strings and integers as a string with Arabic and Urdu digits
     * turned into 0-9, invisible formatting characters removed and Unicode
     * spaces turned into plain spaces, so a number typed on an Urdu keyboard or pasted from Urdu text is checked
     * like any other. Returns null for every other type.
     */
    private static function input(mixed $value): ?string
    {
        if (! is_string($value) && ! is_int($value)) {
            return null;
        }

        return self::clean((string) $value);
    }

    private static function clean(string $value): string
    {
        // preg_replace() returns null for invalid UTF-8; such input then
        // fails the format checks unchanged.
        $value = preg_replace([self::INVISIBLE, self::UNICODE_SPACE], ['', ' '], $value) ?? $value;

        return strtr($value, self::LOCAL_DIGITS);
    }

    private static function digits(string $value): string
    {
        return (string) preg_replace('/\D+/', '', $value);
    }

    private static function compactIban(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        return strtoupper((string) preg_replace('/\s+/', '', self::clean($value)));
    }

    /** ISO 13616 mod-97, computed in chunks so it never overflows an integer. */
    private static function ibanChecksum(string $iban): int
    {
        $rearranged = substr($iban, 4).substr($iban, 0, 4);

        $numeric = '';
        foreach (str_split($rearranged) as $char) {
            $numeric .= ctype_alpha($char) ? (string) (ord($char) - 55) : $char;
        }

        $remainder = 0;
        foreach (str_split($numeric, 7) as $chunk) {
            $remainder = (int) ($remainder.$chunk) % 97;
        }

        return $remainder;
    }
}
