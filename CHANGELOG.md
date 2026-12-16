# Changelog

All notable changes to this package are documented here. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses [Semantic Versioning](https://semver.org/).

## [1.0.0] - 2026-12-16

### Added
- Validation rules for CNIC, Pakistani mobile numbers, IBAN (with mod-97 checksum), NTN and postal codes, as rule objects and as string rules (`cnic`, `pk_mobile`, `pk_iban`, `ntn`, `pk_postal_code`).
- `PakistaniMobile::make()->e164()`, `PakistaniIban::make()->banks([...])` and `Ntn::make()->orCnic()` options.
- `Pakistan` helper class to normalise and format CNICs, mobile numbers and IBANs, and read the gender digit and IBAN bank code.
- English and Urdu validation messages, publishable with `--tag=pakistan-rules-translations`.
