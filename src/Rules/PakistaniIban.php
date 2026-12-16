<?php

declare(strict_types=1);

namespace AsimCreative\PakistanRules\Rules;

use AsimCreative\PakistanRules\Pakistan;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class PakistaniIban implements ValidationRule
{
    /** @var list<string> */
    private array $banks = [];

    public static function make(): self
    {
        return new self();
    }

    /**
     * Only accept IBANs from the given 4-letter bank codes, for example
     * ->banks(['MEZN', 'HABB']) to accept only Meezan Bank and HBL accounts.
     *
     * @param  list<string>  $codes
     */
    public function banks(array $codes): self
    {
        $this->banks = array_values(array_map(
            static fn (string $code): string => strtoupper(trim($code)),
            $codes,
        ));

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! Pakistan::isValidIban($value)) {
            $fail('pakistan-rules::validation.pk_iban')->translate();

            return;
        }

        if ($this->banks !== [] && ! in_array(Pakistan::ibanBankCode($value), $this->banks, true)) {
            $fail('pakistan-rules::validation.pk_iban_bank')->translate();
        }
    }
}
