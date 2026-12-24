<?php

declare(strict_types=1);

namespace AsimCreative\PakistanRules\Tests\Feature;

use AsimCreative\PakistanRules\Pakistan;
use AsimCreative\PakistanRules\PakistanRulesServiceProvider;
use AsimCreative\PakistanRules\Rules\Cnic;
use AsimCreative\PakistanRules\Rules\Ntn;
use AsimCreative\PakistanRules\Rules\PakistaniIban;
use AsimCreative\PakistanRules\Rules\PakistaniMobile;
use AsimCreative\PakistanRules\Rules\PakistaniPostalCode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Validator;
use Orchestra\Testbench\TestCase;

final class ValidationTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [PakistanRulesServiceProvider::class];
    }

    private function errors(array $data, array $rules): array
    {
        return Validator::make($data, $rules)->errors()->toArray();
    }

    public function test_rule_objects_pass_valid_data(): void
    {
        $errors = $this->errors(
            [
                'cnic' => '35202-1234567-1',
                'phone' => '0300-1234567',
                'iban' => 'PK36 SCBL 0000 0011 2345 6702',
                'ntn' => '1234567-8',
                'postal_code' => '74200',
            ],
            [
                'cnic' => ['required', new Cnic()],
                'phone' => ['required', PakistaniMobile::make()],
                'iban' => ['required', PakistaniIban::make()],
                'ntn' => ['required', Ntn::make()],
                'postal_code' => ['required', PakistaniPostalCode::make()],
            ],
        );

        $this->assertSame([], $errors);
    }

    public function test_rule_objects_report_readable_messages(): void
    {
        $errors = $this->errors(
            ['cnic' => '123', 'phone' => '021-35123456'],
            ['cnic' => [new Cnic()], 'phone' => [PakistaniMobile::make()]],
        );

        $this->assertSame(['The cnic must be a valid CNIC, for example 35202-1234567-1.'], $errors['cnic']);
        $this->assertSame(['The phone must be a valid Pakistani mobile number, for example 0300-1234567.'], $errors['phone']);
    }

    public function test_string_rules_work_like_the_rule_objects(): void
    {
        $rules = [
            'cnic' => 'required|cnic',
            'phone' => 'required|pk_mobile',
            'iban' => 'required|pk_iban',
            'ntn' => 'required|ntn',
            'postal_code' => 'required|pk_postal_code',
        ];

        $this->assertSame([], $this->errors([
            'cnic' => '3520212345671',
            'phone' => '+92 300 1234567',
            'iban' => 'PK36SCBL0000001123456702',
            'ntn' => '12345678',
            'postal_code' => '44000',
        ], $rules));

        $errors = $this->errors([
            'cnic' => 'x',
            'phone' => 'x',
            'iban' => 'x',
            'ntn' => 'x',
            'postal_code' => 'x',
        ], $rules);

        $this->assertSame(['The cnic must be a valid CNIC, for example 35202-1234567-1.'], $errors['cnic']);
        $this->assertSame(['The phone must be a valid Pakistani mobile number, for example 0300-1234567.'], $errors['phone']);
        $this->assertStringContainsString('valid Pakistani IBAN', $errors['iban'][0]);
        $this->assertStringContainsString('valid NTN', $errors['ntn'][0]);
        $this->assertStringContainsString('5-digit postal code', $errors['postal_code'][0]);
    }

    public function test_rules_accept_numbers_typed_with_urdu_digits(): void
    {
        $this->assertSame([], $this->errors([
            'cnic' => '۳۵۲۰۲-۱۲۳۴۵۶۷-۱',
            'phone' => '۰۳۰۰-۱۲۳۴۵۶۷',
            'ntn' => '۱۲۳۴۵۶۷-۸',
            'tax_number' => '۳۵۲۰۲۱۲۳۴۵۶۷۱',
            'postal_code' => '۷۴۲۰۰',
        ], [
            'cnic' => ['required', 'cnic'],
            'phone' => ['required', 'pk_mobile'],
            'ntn' => ['required', Ntn::make()],
            'tax_number' => ['required', Ntn::make()->orCnic()],
            'postal_code' => ['required', 'pk_postal_code'],
        ]));
    }

    public function test_string_rules_use_custom_attribute_names(): void
    {
        $errors = Validator::make(['cnic' => 'x'], ['cnic' => 'cnic'], [], ['cnic' => 'CNIC number'])
            ->errors()->toArray();

        $this->assertSame(['The CNIC number must be a valid CNIC, for example 35202-1234567-1.'], $errors['cnic']);
    }

    public function test_custom_messages_override_the_package_message(): void
    {
        $errors = Validator::make(['cnic' => 'x'], ['cnic' => 'cnic'], ['cnic.cnic' => 'Shanakhti card ghalat hai.'])
            ->errors()->toArray();

        $this->assertSame(['Shanakhti card ghalat hai.'], $errors['cnic']);
    }

    public function test_messages_are_available_in_urdu(): void
    {
        $this->app->setLocale('ur');

        $errors = $this->errors(['phone' => 'x', 'cnic' => 'x'], ['phone' => [PakistaniMobile::make()], 'cnic' => 'cnic']);

        $this->assertStringContainsString('پاکستانی موبائل نمبر', $errors['phone'][0]);
        $this->assertStringContainsString('شناختی کارڈ', $errors['cnic'][0]);
    }

    public function test_mobile_rule_can_require_e164(): void
    {
        $rules = ['phone' => [PakistaniMobile::make()->e164()]];

        $this->assertSame([], $this->errors(['phone' => '+923001234567'], $rules));

        $errors = $this->errors(['phone' => '0300-1234567'], $rules);
        $this->assertSame(['The phone must be written as +923001234567.'], $errors['phone']);
    }

    public function test_iban_rule_can_limit_banks(): void
    {
        $rules = ['iban' => [PakistaniIban::make()->banks(['mezn', 'HABB'])]];

        $errors = $this->errors(['iban' => 'PK36SCBL0000001123456702'], $rules);
        $this->assertSame(['The iban must be an account at one of the accepted banks.'], $errors['iban']);

        $this->assertSame([], $this->errors(
            ['iban' => 'PK36SCBL0000001123456702'],
            ['iban' => [PakistaniIban::make()->banks(['SCBL'])]],
        ));
    }

    public function test_ntn_rule_can_accept_a_cnic(): void
    {
        $this->assertSame([], $this->errors(['ntn' => '35202-1234567-1'], ['ntn' => [Ntn::make()->orCnic()]]));

        $errors = $this->errors(['ntn' => '35202-1234567-1'], ['ntn' => [Ntn::make()]]);
        $this->assertSame(['The ntn must be a valid NTN, for example 1234567-8.'], $errors['ntn']);

        $errors = $this->errors(['ntn' => 'x'], ['ntn' => [Ntn::make()->orCnic()]]);
        $this->assertSame(['The ntn must be a valid NTN, for example 1234567-8, or CNIC, for example 35202-1234567-1.'], $errors['ntn']);
    }

    public function test_the_readme_form_request_validates_and_returns_normalised_values(): void
    {
        $this->app['router']->post('/customers', fn (StoreCustomerRequest $request) => $request->validated());

        $this->postJson('/customers', ['cnic' => '35202-1234567-1', 'phone' => '0300 1234567'])
            ->assertOk()
            ->assertExactJson(['cnic' => '3520212345671', 'phone' => '+923001234567']);

        $this->postJson('/customers', ['cnic' => '123', 'phone' => '+923001234567'])
            ->assertJsonValidationErrors(['cnic' => 'must be a valid CNIC'])
            ->assertJsonMissingValidationErrors('phone');
    }

    public function test_nullable_fields_skip_validation(): void
    {
        $this->assertSame([], $this->errors(['phone' => null], ['phone' => ['nullable', PakistaniMobile::make()]]));
        $this->assertSame([], $this->errors(['phone' => null], ['phone' => 'nullable|pk_mobile']));
    }
}

/** The Form Request pattern from the README. */
final class StoreCustomerRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'cnic' => ['required', 'cnic'],
            'phone' => ['required', PakistaniMobile::make()],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'cnic' => Pakistan::normalizeCnic($this->cnic) ?? $this->cnic,
            'phone' => Pakistan::normalizeMobile($this->phone) ?? $this->phone,
        ]);
    }
}
