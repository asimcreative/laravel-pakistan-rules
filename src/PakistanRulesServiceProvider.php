<?php

declare(strict_types=1);

namespace AsimCreative\PakistanRules;

use Illuminate\Contracts\Validation\Factory as ValidationFactory;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Validator;

final class PakistanRulesServiceProvider extends ServiceProvider
{
    /**
     * String rule names and the helper that checks each one.
     *
     * @var array<string, callable(mixed): bool>
     */
    private const STRING_RULES = [
        'cnic' => [Pakistan::class, 'isValidCnic'],
        'pk_mobile' => [Pakistan::class, 'isValidMobile'],
        'pk_iban' => [Pakistan::class, 'isValidIban'],
        'ntn' => [Pakistan::class, 'isValidNtn'],
        'pk_postal_code' => [Pakistan::class, 'isValidPostalCode'],
    ];

    public function boot(): void
    {
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'pakistan-rules');

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../lang' => $this->app->langPath('vendor/pakistan-rules'),
            ], 'pakistan-rules-translations');
        }

        $this->callAfterResolving('validator', function (ValidationFactory $factory): void {
            foreach (self::STRING_RULES as $name => $check) {
                $factory->extend($name, static fn (string $attribute, mixed $value): bool => $check($value));

                // Use the package message unless the app defines its own validation.<rule> line.
                $factory->replacer($name, function (string $message, string $attribute, string $rule, array $parameters, Validator $validator) use ($name): string {
                    if ($message !== "validation.{$name}") {
                        return $message;
                    }

                    return $this->app['translator']->get("pakistan-rules::validation.{$name}", [
                        'attribute' => $validator->getDisplayableAttribute($attribute),
                    ]);
                });
            }
        });
    }
}
