<?php

declare(strict_types=1);

namespace AsimCreative\PakistanRules\Tests\Unit;

use AsimCreative\PakistanRules\Pakistan;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PakistanTest extends TestCase
{
    // ---------------------------------------------------------------- CNIC

    #[DataProvider('validCnics')]
    public function test_it_accepts_valid_cnics(mixed $cnic): void
    {
        $this->assertTrue(Pakistan::isValidCnic($cnic));
    }

    public static function validCnics(): array
    {
        return [
            'with dashes' => ['35202-1234567-1'],
            'without dashes' => ['3520212345671'],
            'surrounding spaces' => ['  42101-1234567-2  '],
            'integer' => [3520212345671],
        ];
    }

    #[DataProvider('invalidCnics')]
    public function test_it_rejects_invalid_cnics(mixed $cnic): void
    {
        $this->assertFalse(Pakistan::isValidCnic($cnic));
    }

    public static function invalidCnics(): array
    {
        return [
            'too short' => ['35202-123456-1'],
            'too long' => ['35202-12345678-1'],
            'only one dash' => ['35202-12345671'],
            'misplaced dashes' => ['3520-21234567-1'],
            'letters' => ['3520A-1234567-1'],
            'starts with zero' => ['05202-1234567-1'],
            'spaces inside' => ['35202 1234567 1'],
            'empty' => [''],
            'null' => [null],
            'array' => [['35202-1234567-1']],
            'float' => [3520212345671.0],
        ];
    }

    public function test_it_formats_and_normalizes_cnics(): void
    {
        $this->assertSame('35202-1234567-1', Pakistan::formatCnic('3520212345671'));
        $this->assertSame('3520212345671', Pakistan::normalizeCnic('35202-1234567-1'));
        $this->assertNull(Pakistan::formatCnic('invalid'));
        $this->assertNull(Pakistan::normalizeCnic('invalid'));
    }

    public function test_it_reads_gender_from_the_last_digit(): void
    {
        $this->assertSame('male', Pakistan::cnicGender('35202-1234567-1'));
        $this->assertSame('female', Pakistan::cnicGender('35202-1234567-4'));
        $this->assertSame('female', Pakistan::cnicGender('35202-1234567-0'));
        $this->assertNull(Pakistan::cnicGender('nope'));
    }

    // -------------------------------------------------------------- Mobile

    #[DataProvider('validMobiles')]
    public function test_it_normalizes_valid_mobiles(string $input): void
    {
        $this->assertSame('+923001234567', Pakistan::normalizeMobile($input));
        $this->assertTrue(Pakistan::isValidMobile($input));
    }

    public static function validMobiles(): array
    {
        return [
            'local' => ['03001234567'],
            'local with dash' => ['0300-1234567'],
            'local with space' => ['0300 1234567'],
            'e164' => ['+923001234567'],
            'e164 with spaces' => ['+92 300 1234567'],
            'country code without plus' => ['923001234567'],
            'international prefix' => ['00923001234567'],
            'brackets and dots' => ['(0300) 123.4567'],
            'bracketed trunk zero' => ['+92 (0)300 1234567'],
            'bracketed trunk zero, no spaces' => ['+92(0)3001234567'],
            'bracketed trunk zero after 0092' => ['0092 (0) 300-1234567'],
        ];
    }

    #[DataProvider('invalidMobiles')]
    public function test_it_rejects_invalid_mobiles(mixed $input): void
    {
        $this->assertNull(Pakistan::normalizeMobile($input));
        $this->assertFalse(Pakistan::isValidMobile($input));
    }

    public static function invalidMobiles(): array
    {
        return [
            'landline' => ['021-35123456'],
            'too short' => ['0300123456'],
            'too long' => ['030012345678'],
            'not a 3 after the prefix' => ['04001234567'],
            'other country' => ['+913001234567'],
            'trunk zero after country code without brackets' => ['+9203001234567'],
            'letters' => ['0300-ABCDEFG'],
            'unbalanced closing bracket' => ['0300-1234567)'],
            'unbalanced opening bracket' => ['(0300 1234567'],
            'nested brackets' => ['((0300)) 1234567'],
            'empty brackets' => ['() 0300-1234567'],
            'null' => [null],
            'integer loses leading zero' => [3001234567],
        ];
    }

    public function test_it_formats_mobiles_in_every_style(): void
    {
        $this->assertSame('+923001234567', Pakistan::formatMobile('0300-1234567'));
        $this->assertSame('0300-1234567', Pakistan::formatMobile('+923001234567', Pakistan::MOBILE_LOCAL));
        $this->assertSame('+92 300 1234567', Pakistan::formatMobile('03001234567', Pakistan::MOBILE_INTERNATIONAL));
        $this->assertNull(Pakistan::formatMobile('12345'));
    }

    // ---------------------------------------------------------------- IBAN

    public function test_it_accepts_valid_ibans_in_any_spacing_or_case(): void
    {
        $this->assertTrue(Pakistan::isValidIban('PK36SCBL0000001123456702'));
        $this->assertTrue(Pakistan::isValidIban('PK36 SCBL 0000 0011 2345 6702'));
        $this->assertTrue(Pakistan::isValidIban('pk36scbl0000001123456702'));
    }

    public function test_it_accepts_letters_in_the_iban_account_part(): void
    {
        // PK2!n4!a16!c in the SWIFT IBAN registry: the account part is alphanumeric.
        $this->assertTrue(Pakistan::isValidIban('PK42HABB0012ZX34567890AB'));
        $this->assertTrue(Pakistan::isValidIban('pk42 habb 0012 zx34 5678 90ab'));
        $this->assertSame('PK42 HABB 0012 ZX34 5678 90AB', Pakistan::formatIban('pk42habb0012zx34567890ab'));
        $this->assertSame('PK42HABB0012ZX34567890AB', Pakistan::normalizeIban('PK42 HABB 0012 ZX34 5678 90AB'));
        $this->assertSame('HABB', Pakistan::ibanBankCode('PK42HABB0012ZX34567890AB'));
    }

    #[DataProvider('invalidIbans')]
    public function test_it_rejects_invalid_ibans(mixed $iban): void
    {
        $this->assertFalse(Pakistan::isValidIban($iban));
    }

    public static function invalidIbans(): array
    {
        return [
            'wrong check digits' => ['PK37SCBL0000001123456702'],
            'changed account digit' => ['PK36SCBL0000001123456703'],
            'other country' => ['GB82WEST12345698765432'],
            'too short' => ['PK36SCBL000000112345670'],
            'digits in bank code' => ['PK36SCB10000001123456702'],
            'letters in the account part with wrong check digits' => ['PK43HABB0012ZX34567890AB'],
            'changed letter in the account part' => ['PK42HABB0012ZY34567890AB'],
            'punctuation in the account part' => ['PK36SCBL000000112345670_'],
            'null' => [null],
            'integer' => [123],
        ];
    }

    public function test_it_formats_ibans_and_reads_the_bank_code(): void
    {
        $this->assertSame('PK36 SCBL 0000 0011 2345 6702', Pakistan::formatIban('pk36scbl0000001123456702'));
        $this->assertSame('PK36SCBL0000001123456702', Pakistan::normalizeIban('PK36 SCBL 0000 0011 2345 6702'));
        $this->assertSame('SCBL', Pakistan::ibanBankCode('PK36SCBL0000001123456702'));
        $this->assertNull(Pakistan::ibanBankCode('PK37SCBL0000001123456702'));
    }

    // ------------------------------------------------------ NTN and postal

    public function test_it_validates_ntns(): void
    {
        $this->assertTrue(Pakistan::isValidNtn('1234567-8'));
        $this->assertTrue(Pakistan::isValidNtn('12345678'));
        $this->assertTrue(Pakistan::isValidNtn(12345678));
        $this->assertFalse(Pakistan::isValidNtn('123456-7'));
        $this->assertFalse(Pakistan::isValidNtn('1234567-89'));
        $this->assertFalse(Pakistan::isValidNtn('ABCDEFG-H'));
    }

    public function test_ntn_check_is_format_only(): void
    {
        // The last digit is not verified as a check digit: any digit is accepted.
        foreach (range(0, 9) as $digit) {
            $this->assertTrue(Pakistan::isValidNtn('1234567-'.$digit));
        }
    }

    public function test_it_formats_and_normalizes_ntns(): void
    {
        $this->assertSame('1234567-8', Pakistan::formatNtn('12345678'));
        $this->assertSame('1234567-8', Pakistan::formatNtn(' 1234567-8 '));
        $this->assertSame('0123456-7', Pakistan::formatNtn('01234567'));
        $this->assertSame('12345678', Pakistan::normalizeNtn('1234567-8'));
        $this->assertSame('12345678', Pakistan::normalizeNtn(12345678));

        // A CNIC used as a tax number is not an NTN; use the CNIC helpers for it.
        foreach (['123456-7', '35202-1234567-1', '', null, ['1234567-8']] as $invalid) {
            $this->assertNull(Pakistan::formatNtn($invalid));
            $this->assertNull(Pakistan::normalizeNtn($invalid));
        }
    }

    public function test_it_validates_postal_codes(): void
    {
        $this->assertTrue(Pakistan::isValidPostalCode('74200'));
        $this->assertTrue(Pakistan::isValidPostalCode(44000));
        $this->assertFalse(Pakistan::isValidPostalCode('7420'));
        $this->assertFalse(Pakistan::isValidPostalCode('742000'));
        $this->assertFalse(Pakistan::isValidPostalCode('04200'));
        $this->assertFalse(Pakistan::isValidPostalCode('74A00'));
    }

    // ------------------------------------------------- Urdu and Arabic digits

    public function test_it_accepts_urdu_and_arabic_keyboard_digits(): void
    {
        // Urdu/Persian digits (U+06F0-U+06F9)
        $this->assertSame('35202-1234567-1', Pakistan::formatCnic('۳۵۲۰۲-۱۲۳۴۵۶۷-۱'));
        $this->assertSame('3520212345671', Pakistan::normalizeCnic('۳۵۲۰۲۱۲۳۴۵۶۷۱'));
        $this->assertSame('female', Pakistan::cnicGender('۳۵۲۰۲-۱۲۳۴۵۶۷-۴'));
        $this->assertSame('+923001234567', Pakistan::normalizeMobile('۰۳۰۰-۱۲۳۴۵۶۷'));
        $this->assertSame('0300-1234567', Pakistan::formatMobile('+۹۲ ۳۰۰ ۱۲۳۴۵۶۷', Pakistan::MOBILE_LOCAL));
        $this->assertSame('1234567-8', Pakistan::formatNtn('۱۲۳۴۵۶۷۸'));
        $this->assertTrue(Pakistan::isValidPostalCode('۷۴۲۰۰'));
        $this->assertSame('PK36SCBL0000001123456702', Pakistan::normalizeIban('PK۳۶ SCBL ۰۰۰۰ ۰۰۱۱ ۲۳۴۵ ۶۷۰۲'));

        // Eastern Arabic digits (U+0660-U+0669)
        $this->assertSame('3520212345671', Pakistan::normalizeCnic('٣٥٢٠٢-١٢٣٤٥٦٧-١'));
        $this->assertSame('+923001234567', Pakistan::normalizeMobile('٠٣٠٠١٢٣٤٥٦٧'));

        // Mixed with ASCII digits is the same number
        $this->assertSame('3520212345671', Pakistan::normalizeCnic('35202-۱۲۳۴۵۶۷-1'));
    }

    public function test_a_mobile_number_can_mix_ascii_and_urdu_digits(): void
    {
        $this->assertSame('+923001234567', Pakistan::normalizeMobile('0300-۱۲۳۴567'));
        $this->assertSame('+923001234567', Pakistan::normalizeMobile('+92 ۳00 1234۵۶۷'));
    }

    public function test_it_ignores_invisible_marks_pasted_with_a_number(): void
    {
        // WhatsApp and Urdu text wrap numbers in direction marks and embeddings.
        $this->assertSame('+923001234567', Pakistan::normalizeMobile("\u{202A}+92 300 1234567\u{202C}"));
        $this->assertSame('+923001234567', Pakistan::normalizeMobile("\u{200E}0300-1234567\u{200E}"));
        $this->assertSame('+923001234567', Pakistan::normalizeMobile("\u{2066}۰۳۰۰-۱۲۳۴۵۶۷\u{2069}"));
        $this->assertSame('3520212345671', Pakistan::normalizeCnic("35202-1234567-1\u{200F}"));
        $this->assertSame('3520212345671', Pakistan::normalizeCnic("\u{FEFF}3520212345671"));
        $this->assertSame('3520212345671', Pakistan::normalizeCnic("35202\u{061C}-1234567\u{200B}-1"));
        $this->assertSame('1234567-8', Pakistan::formatNtn("\u{200F}1234567-8"));
        $this->assertTrue(Pakistan::isValidPostalCode("\u{200E}74200"));
        $this->assertSame('PK36SCBL0000001123456702', Pakistan::normalizeIban("\u{202A}PK36 SCBL 0000 0011 2345 6702\u{202C}"));
    }

    public function test_it_reads_non_breaking_and_other_unicode_spaces_as_spaces(): void
    {
        // Web pages, Word and contact apps often use these instead of a plain space.
        $this->assertSame('+923001234567', Pakistan::normalizeMobile("+92\u{00A0}300\u{00A0}1234567"));
        $this->assertSame('+923001234567', Pakistan::normalizeMobile("0300\u{202F}1234567"));
        $this->assertSame('+923001234567', Pakistan::normalizeMobile("+92\u{2009}300\u{3000}1234567"));
        $this->assertSame('PK36SCBL0000001123456702', Pakistan::normalizeIban("PK36\u{00A0}SCBL\u{00A0}0000\u{00A0}0011\u{00A0}2345\u{00A0}6702"));
        $this->assertSame('3520212345671', Pakistan::normalizeCnic("\u{00A0}35202-1234567-1\u{00A0}"));
        $this->assertSame('1234567-8', Pakistan::formatNtn("1234567-8\u{00A0}"));
        $this->assertTrue(Pakistan::isValidPostalCode("74200\u{00A0}"));

        // A space inside a CNIC is still rejected, whichever kind it is.
        $this->assertFalse(Pakistan::isValidCnic("35202\u{00A0}1234567\u{00A0}1"));
    }

    public function test_invisible_marks_do_not_rescue_an_invalid_number(): void
    {
        $this->assertFalse(Pakistan::isValidCnic("\u{200F}35202-123456-1"));   // 12 digits
        $this->assertFalse(Pakistan::isValidMobile("\u{202A}021-34567890\u{202C}")); // landline
        $this->assertFalse(Pakistan::isValidMobile("\u{200E}"));
        $this->assertFalse(Pakistan::isValidMobile("\xff0300-1234567"));        // invalid UTF-8
    }

    public function test_urdu_digits_still_follow_the_format_rules(): void
    {
        $this->assertFalse(Pakistan::isValidCnic('۳۵۲۰۲-۱۲۳۴۵۶-۱'));      // 12 digits
        $this->assertFalse(Pakistan::isValidCnic('۰۵۲۰۲-۱۲۳۴۵۶۷-۱'));     // starts with zero
        $this->assertFalse(Pakistan::isValidMobile('۰۲۱-۳۴۵۶۷۸۹۰'));       // landline
        $this->assertFalse(Pakistan::isValidNtn('۱۲۳۴۵۶-۷'));
        $this->assertFalse(Pakistan::isValidPostalCode('۰۴۲۰۰'));
        $this->assertFalse(Pakistan::isValidIban('PK۳۷SCBL0000001123456702')); // wrong check digits
    }
}
