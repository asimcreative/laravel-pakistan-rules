# Changelog

All notable changes to this package are documented here. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses [Semantic Versioning](https://semver.org/).

## Unreleased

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
