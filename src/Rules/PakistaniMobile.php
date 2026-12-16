<?php

declare(strict_types=1);

namespace AsimCreative\PakistanRules\Rules;

use AsimCreative\PakistanRules\Pakistan;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class PakistaniMobile implements ValidationRule
{
    private bool $e164Only = false;

    public static function make(): self
    {
        return new self();
    }

    /** Accept only the E.164 form (+923001234567), for example in an API. */
    public function e164(): self
    {
        $this->e164Only = true;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $normalized = Pakistan::normalizeMobile($value);

        if ($normalized === null) {
            $fail('pakistan-rules::validation.pk_mobile')->translate();

            return;
        }

        if ($this->e164Only && $value !== $normalized) {
            $fail('pakistan-rules::validation.pk_mobile_e164')->translate();
        }
    }
}
