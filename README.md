# Laravel Pakistan Rules: CNIC, mobile number, IBAN and NTN validation for Laravel

Laravel Pakistan Rules is a free, open-source validation package for Laravel 12 and 13 that checks Pakistani data (CNIC, mobile numbers, IBAN with checksum, NTN and postal codes) and normalises and formats it, with error messages in English and Urdu. It is built by [Muhammad Asim Saleem](https://www.asimsaleem.dev).

[![CI](https://github.com/asimcreative/laravel-pakistan-rules/actions/workflows/ci.yml/badge.svg)](https://github.com/asimcreative/laravel-pakistan-rules/actions/workflows/ci.yml) [![Latest Version](https://img.shields.io/packagist/v/asimcreative/laravel-pakistan-rules.svg)](https://packagist.org/packages/asimcreative/laravel-pakistan-rules) [![Total Downloads](https://img.shields.io/packagist/dt/asimcreative/laravel-pakistan-rules.svg)](https://packagist.org/packages/asimcreative/laravel-pakistan-rules) [![Laravel 12 | 13](https://img.shields.io/badge/Laravel-12%20%7C%2013-FF2D20?style=flat-square&logo=laravel&logoColor=white)](https://laravel.com) [![PHP 8.2+](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat-square&logo=php&logoColor=white)](https://www.php.net) [![License: MIT](https://img.shields.io/badge/License-MIT-00dca0?style=flat-square)](LICENSE)

```bash
composer require asimcreative/laravel-pakistan-rules
```

Almost every Pakistani app needs these checks, and most projects end up copying the same half-right regex from one controller to the next. This package does them properly, in one place, with tests:

```php
$request->validate([
    'cnic'  => ['required', 'cnic'],
    'phone' => ['required', 'pk_mobile'],
    'iban'  => ['nullable', 'pk_iban'],
]);
```

## Features

- String rules `cnic`, `pk_mobile`, `pk_iban`, `ntn` and `pk_postal_code`, plus rule objects with options
- Mobile numbers in local or international form (`0300-1234567`, `+92 300 1234567`), with an option to require E.164
- IBAN check digits verified with the ISO 13616 mod-97 algorithm, and an optional bank allowlist
- NTN rule that can also accept a CNIC for individuals
- Framework-free `Pakistan` helpers to normalise and format CNIC, mobile numbers, IBAN and NTN for storage
- Validation messages in English and Urdu that follow your app's locale
- Nothing to configure; Laravel 12 and 13, PHP 8.2+

## Contents

- [Features](#features)

- [Installation](#installation)
- [Rules at a glance](#rules-at-a-glance)
- [Usage](#usage)
- [Helpers: normalise and format](#helpers-normalise-and-format)
- [Messages and Urdu translations](#messages-and-urdu-translations)
- [What exactly is validated](#what-exactly-is-validated)
- [FAQ](#faq)
- [Testing](#testing)
- [License](#license)

## Installation

```bash
composer require asimcreative/laravel-pakistan-rules
```

The service provider is auto-discovered. There is nothing to configure.

**Requirements:** PHP 8.2+, Laravel 12 or 13.

## Rules at a glance

| Data | String rule | Rule object | Accepts |
| :--- | :--- | :--- | :--- |
| CNIC | `cnic` | `new Cnic()` | `35202-1234567-1`, `3520212345671` |
| Mobile number | `pk_mobile` | `PakistaniMobile::make()` | `0300-1234567`, `03001234567`, `+92 300 1234567`, `923001234567`, `00923001234567`, `+92 (0)300 1234567` |
| IBAN | `pk_iban` | `PakistaniIban::make()` | `PK36SCBL0000001123456702`, `PK36 SCBL 0000 0011 2345 6702` (checksum verified) |
| NTN | `ntn` | `Ntn::make()` | `1234567-8`, `12345678` |
| Postal code | `pk_postal_code` | `PakistaniPostalCode::make()` | `74200`, `44000` |

## Usage

### String rules

```php
use Illuminate\Http\Request;

public function store(Request $request)
{
    $data = $request->validate([
        'name'        => ['required', 'string', 'max:100'],
        'cnic'        => ['required', 'cnic'],
        'phone'       => ['required', 'pk_mobile'],
        'iban'        => ['nullable', 'pk_iban'],
        'ntn'         => ['nullable', 'ntn'],
        'postal_code' => ['nullable', 'pk_postal_code'],
    ]);
}
```

### Rule objects (with options)

```php
use AsimCreative\PakistanRules\Rules\Cnic;
use AsimCreative\PakistanRules\Rules\Ntn;
use AsimCreative\PakistanRules\Rules\PakistaniIban;
use AsimCreative\PakistanRules\Rules\PakistaniMobile;

$request->validate([
    'cnic'  => ['required', new Cnic()],

    // API clients must send +923001234567 exactly
    'phone' => ['required', PakistaniMobile::make()->e164()],

    // Only accept accounts from these banks (4-letter IBAN bank codes)
    'iban'  => ['required', PakistaniIban::make()->banks(['MEZN', 'HABB'])],

    // Companies have an NTN; individuals registered with FBR use their CNIC
    'tax_number' => ['required', Ntn::make()->orCnic()],
]);
```

### In a Form Request

```php
use AsimCreative\PakistanRules\Rules\PakistaniMobile;
use Illuminate\Foundation\Http\FormRequest;

class StoreCustomerRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'cnic'  => ['required', 'cnic', 'unique:customers,cnic'],
            'phone' => ['required', PakistaniMobile::make()],
        ];
    }
}
```

## Helpers: normalise and format

Validation tells you the input is right. You still want to **store it one way**, whatever the user typed. `AsimCreative\PakistanRules\Pakistan` has framework-free helpers for that. Every method accepts untrusted input and returns `null` instead of throwing.

```php
use AsimCreative\PakistanRules\Pakistan;

// CNIC
Pakistan::formatCnic('3520212345671');        // "35202-1234567-1"
Pakistan::normalizeCnic('35202-1234567-1');   // "3520212345671"
Pakistan::cnicGender('35202-1234567-1');      // "male" (odd last digit; even = "female")

// Mobile numbers
Pakistan::normalizeMobile('0300-1234567');                               // "+923001234567"
Pakistan::formatMobile('+923001234567', Pakistan::MOBILE_LOCAL);         // "0300-1234567"
Pakistan::formatMobile('03001234567', Pakistan::MOBILE_INTERNATIONAL);   // "+92 300 1234567"

// IBAN
Pakistan::formatIban('pk36scbl0000001123456702');  // "PK36 SCBL 0000 0011 2345 6702"
Pakistan::normalizeIban('PK36 SCBL 0000 0011 2345 6702'); // "PK36SCBL0000001123456702"
Pakistan::ibanBankCode('PK36SCBL0000001123456702');       // "SCBL"

// NTN
Pakistan::formatNtn('12345678');              // "1234567-8"
Pakistan::normalizeNtn('1234567-8');          // "12345678"

// Plain checks
Pakistan::isValidCnic($value);
Pakistan::isValidMobile($value);
Pakistan::isValidIban($value);
Pakistan::isValidNtn($value);
Pakistan::isValidPostalCode($value);
```

A common pattern is to normalise in the Form Request, so the database only ever sees one format:

```php
protected function prepareForValidation(): void
{
    $this->merge([
        // Keep what the user typed when it is not valid, so the rule can report it.
        'cnic'  => Pakistan::normalizeCnic($this->cnic) ?? $this->cnic,
        'phone' => Pakistan::normalizeMobile($this->phone) ?? $this->phone,
    ]);
}
```

Do this in `prepareForValidation()`, not in `passedValidation()`: `$request->validated()` returns the data as it was when the rules ran, so a later `merge()` does not reach it. It also makes `unique:customers,cnic` compare the same format that is stored, so `35202-1234567-1` and `3520212345671` count as the same CNIC.

If the table already holds CNICs or phone numbers in other formats, normalise those rows once before you rely on `unique`. Otherwise the new, normalised value is compared with old rows stored as typed, and a duplicate can get through. A one-off command or migration can do it in batches:

```php
use App\Models\Customer;
use AsimCreative\PakistanRules\Pakistan;

Customer::query()->chunkById(500, function ($customers) {
    foreach ($customers as $customer) {
        $customer->update([
            'cnic'  => Pakistan::normalizeCnic($customer->cnic) ?? $customer->cnic,
            'phone' => Pakistan::normalizeMobile($customer->phone) ?? $customer->phone,
        ]);
    }
});
```

If two rows turn out to hold the same CNIC, a unique index on the column makes that update fail. Find and merge those rows first.

## Messages and Urdu translations

Messages ship in English (`en`) and Urdu (`ur`) and follow your app's locale:

| Locale | Example |
| :--- | :--- |
| `en` | The phone must be a valid Pakistani mobile number, for example 0300-1234567. |
| `ur` | phone درست پاکستانی موبائل نمبر ہونا چاہیے، مثلاً 0300-1234567۔ |

Your own messages always win. Use any of the usual Laravel ways:

```php
// Per request
$request->validate(['cnic' => 'cnic'], ['cnic.cnic' => 'Please enter your 13-digit CNIC.']);

// App-wide, in lang/en/validation.php
'cnic' => 'Please enter your 13-digit CNIC.',
```

To edit the package's own translations, or add another language, publish them:

```bash
php artisan vendor:publish --tag=pakistan-rules-translations
```

## What exactly is validated

| Data | Rule |
| :--- | :--- |
| **CNIC** | 13 digits, first digit 1–9. Dashes are optional, but if used they must be in both standard places (`XXXXX-XXXXXXX-X`). Spaces inside the number are rejected. |
| **Mobile** | After removing spaces, dashes, brackets and dots (brackets must be in matching pairs, so `0300-1234567)` is rejected): a `0`, `92`, `+92` or `0092` prefix (a trunk zero written in brackets after the country code, as in `+92 (0)300 1234567`, is dropped), then `3` and nine more digits. Landlines are rejected. The number's network is not checked, because numbers can be ported between networks. |
| **IBAN** | `PK`, 2 check digits, a 4-letter bank code and a 16-character account number of letters or digits (24 characters). Spaces and lowercase are allowed. Check digits are verified with the ISO 13616 mod-97 algorithm, which catches typos. |
| **NTN** | 7 digits and one more digit, with an optional dash: `1234567-8`. Only the format is checked; the last digit is not verified as a check digit. Use `Ntn::make()->orCnic()` to also accept a CNIC. |
| **Postal code** | 5 digits, not starting with 0. |

Digits typed on an Urdu or Arabic keyboard (`۰`–`۹` and `٠`–`٩`) are read as `0`–`9` by every rule and helper, so `۳۵۲۰۲-۱۲۳۴۵۶۷-۱` is a valid CNIC and `Pakistan::normalizeCnic()` returns `3520212345671`. Invisible formatting characters that copy and paste carries along, such as the direction marks WhatsApp and Urdu text put around a number (U+200B to U+200F, U+202A to U+202E, U+2060, U+2066 to U+2069, U+061C and U+FEFF), are removed wherever they appear. Non-breaking and other Unicode spaces are read as ordinary spaces.

These are **format** checks. They tell you the input is well-formed, not that the CNIC, account or tax number exists. Use NADRA, your bank or FBR services when you need that.

## FAQ

### Is Laravel Pakistan Rules free?

Yes. It is open source under the MIT License and installs from Packagist with `composer require asimcreative/laravel-pakistan-rules`. The service provider is auto-discovered and there is nothing to configure.

### Which Laravel and PHP versions are supported?

Laravel 12 and 13 on PHP 8.2 or newer. CI runs the tests on PHP 8.2, 8.3 and 8.4 with Laravel 12, on PHP 8.3 and 8.4 with Laravel 13, and once with the lowest allowed dependency versions.

### How do I validate a Pakistani CNIC in Laravel?

Add the `cnic` rule (or `new Cnic()`): `$request->validate(['cnic' => ['required', 'cnic']])`. It accepts `35202-1234567-1` and `3520212345671`, and `Pakistan::normalizeCnic()` turns either form into 13 digits for storage.

### Does it check that a CNIC, IBAN or NTN really exists?

No. These are format checks (plus the IBAN checksum), so they tell you the input is well-formed, not that the number is registered. Use NADRA, your bank or FBR services when you need that.

### Does the mobile rule check the network (Jazz, Zong, Telenor, Ufone)?

No. Numbers can be ported between networks, so the rule only checks the format: a `0`, `92`, `+92` or `0092` prefix (a trunk zero written in brackets after the country code, as in `+92 (0)300 1234567`, is dropped), then `3` and nine more digits. Landlines are rejected.

### Is there a JavaScript version for frontend forms?

Yes. [pakistan-validators](https://github.com/asimcreative/pakistan-validators) has the same checks for JavaScript and TypeScript.

## Testing

```bash
composer install
composer test
```

Tests run against Laravel 12 and 13.

## Related

- [**pakistan-validators**](https://github.com/asimcreative/pakistan-validators): the same checks for JavaScript and TypeScript, for your frontend forms.

## Contributing

Issues and pull requests are welcome. Please include a test for any change in behaviour.

## License

Released under the [MIT License](LICENSE). Made in Karachi by [Muhammad Asim Saleem](https://www.asimsaleem.dev).
