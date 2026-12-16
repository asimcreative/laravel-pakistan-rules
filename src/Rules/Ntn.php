<?php

declare(strict_types=1);

namespace AsimCreative\PakistanRules\Rules;

use AsimCreative\PakistanRules\Pakistan;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class Ntn implements ValidationRule
{
    private bool $allowCnic = false;

    public static function make(): self
    {
        return new self();
    }

    /** Individuals registered with FBR use their CNIC as their tax number; accept that too. */
    public function orCnic(): self
    {
        $this->allowCnic = true;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (Pakistan::isValidNtn($value)) {
            return;
        }

        if ($this->allowCnic && Pakistan::isValidCnic($value)) {
            return;
        }

        $fail('pakistan-rules::validation.'.($this->allowCnic ? 'ntn_or_cnic' : 'ntn'))->translate();
    }
}
