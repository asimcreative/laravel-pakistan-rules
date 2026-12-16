<?php

declare(strict_types=1);

namespace AsimCreative\PakistanRules\Rules;

use AsimCreative\PakistanRules\Pakistan;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class PakistaniPostalCode implements ValidationRule
{
    public static function make(): self
    {
        return new self();
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! Pakistan::isValidPostalCode($value)) {
            $fail('pakistan-rules::validation.pk_postal_code')->translate();
        }
    }
}
