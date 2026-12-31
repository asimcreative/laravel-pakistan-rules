# Changelog

All notable changes to this package are documented here. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses [Semantic Versioning](https://semver.org/).

## Unreleased

### Fixed
- A valid number containing a non-breaking space or another Unicode space (U+00A0, U+202F, U+2009, U+3000 and the rest of the space separator category), as copied from web pages, Word or contact apps, was rejected. Every rule and `Pakistan` helper now reads these as a plain space. The format rules are unchanged, so a space inside a CNIC is still rejected.

## [1.2.1] - 2026-12-28

### Fixed
- A valid number pasted with invisible formatting characters was rejected. Copy and paste from WhatsApp or Urdu text often wraps a number in direction marks or embeddings (for example U+202A ... U+202C or U+200E), and the BOM or a zero-width space can end up inside it. Every rule and `Pakistan` helper now removes U+200B to U+200F, U+202A to U+202E, U+2060, U+2066 to U+2069, U+061C and U+FEFF wherever they appear, before the format checks. A number that is wrong without them is still rejected. Raised by a reader on dev.to.

## [1.2.0] - 2026-12-24

### Added
- Digits typed on an Urdu or Arabic keyboard are accepted. Urdu/Persian digits (`۰`–`۹`, U+06F0–U+06F9) and Eastern Arabic digits (`٠`–`٩`, U+0660–U+0669) are read as `0`–`9` by every rule and `Pakistan` helper, and the normalise and format helpers return plain `0`–`9`. Before, a valid CNIC such as `۳۵۲۰۲-۱۲۳۴۵۶۷-۱` or a mobile number such as `۰۳۰۰-۱۲۳۴۵۶۷` was rejected. The format rules themselves are unchanged.

### Changed
- The `ntn_or_cnic` message (from `Ntn::make()->orCnic()`) now gives an example of both accepted formats, like every other message: "The :attribute must be a valid NTN, for example 1234567-8, or CNIC, for example 35202-1234567-1." The Urdu message changed the same way. Apps that published the translations keep their own text.
- README: a note that `unique` only works on a table whose existing rows are already normalised, with a batch command to normalise them.

### Fixed
- IBAN: the 16-character account part was accepted only as digits. The SWIFT IBAN registry defines Pakistani IBANs as `PK2!n4!a16!c`, so the account part may also contain letters, and a valid IBAN such as `PK42 HABB 0012 ZX34 5678 90AB` was rejected by `pk_iban`, `PakistaniIban` and `Pakistan::isValidIban()`. Letters are now accepted there; the mod-97 check is unchanged. Same change as in the `pakistan-validators` JavaScript package.
- Mobile: unbalanced brackets were accepted, so `0300-1234567)` or `(0300 1234567` passed `pk_mobile`, `PakistaniMobile` and `Pakistan::isValidMobile()`. Brackets must now come in non-empty, non-nested pairs, as in `(0300) 1234567` or `+92 (0)300 1234567`. Same change as in the `pakistan-validators` JavaScript package.

## [1.1.0] - 2026-12-21

### Added
- Mobile numbers written with the trunk zero in brackets after the country code, such as `+92 (0)300 1234567`, are now accepted and normalised to `+923001234567`. Before, they were rejected. Without brackets (`+9203001234567`) the number is still rejected.
- `Pakistan::formatNtn()` (`1234567-8`) and `Pakistan::normalizeNtn()` (`12345678`). The `ntn` rule accepts both forms, but there was no helper to store them one way, as there is for CNICs, mobile numbers and IBANs.

### Fixed
- README: the Form Request example normalised in `passedValidation()`, which does not change what `$request->validated()` returns, so the raw input was still stored. It now uses `prepareForValidation()`, which also makes a `unique` rule compare the stored format. A test runs the new example.

## [1.0.1] - 2026-12-16

### Fixed
- The NTN docblock and README described the eighth digit as a check digit. Only the format is checked (7 digits, optional dash, one more digit); the wording now says so, and a test pins that behaviour.

### Changed
- README: install from GitHub through a Composer VCS repository (the package is not on Packagist yet); version badge updated to 1.0.1.

## [1.0.0] - 2026-12-16

### Added
- Validation rules for CNIC, Pakistani mobile numbers, IBAN (with mod-97 checksum), NTN and postal codes, as rule objects and as string rules (`cnic`, `pk_mobile`, `pk_iban`, `ntn`, `pk_postal_code`).
- `PakistaniMobile::make()->e164()`, `PakistaniIban::make()->banks([...])` and `Ntn::make()->orCnic()` options.
- `Pakistan` helper class to normalise and format CNICs, mobile numbers and IBANs, and read the gender digit and IBAN bank code.
- English and Urdu validation messages, publishable with `--tag=pakistan-rules-translations`.
