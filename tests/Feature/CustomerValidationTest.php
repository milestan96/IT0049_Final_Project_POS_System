<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CustomerValidationTest extends TestCase
{
    use RefreshDatabase;

    public static function validNames(): array
    {
        return [
            'minimum length' => ['Al'],
            'Unicode letters' => ['José Dela Cruz'],
            'non-Latin letters' => ['李 雷'],
            'maximum length' => [str_repeat('A', 100)],
        ];
    }

    #[DataProvider('validNames')]
    public function test_valid_names_and_phone_are_saved(string $name): void
    {
        $this->actingAs(User::factory()->create());
        $data = $this->customerData(['full_name' => $name]);

        $this->post(route('customers.store'), $data)
            ->assertRedirect(route('customers.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('customers', $data);
        $this->assertDatabaseCount('customers', 1);
    }

    public static function invalidNames(): array
    {
        return [
            'required' => ['', 'The full name field is required.'],
            'too short' => ['J', 'The full name field must be at least 2 characters.'],
            'digits' => ['Jamie Cruz2', 'The full name field format is invalid.'],
            'punctuation' => ['Jamie-Cruz', 'The full name field format is invalid.'],
            'repeated spaces' => ['Jamie  Cruz', 'The full name field format is invalid.'],
            'too long' => [str_repeat('A', 101), 'The full name field must not be greater than 100 characters.'],
        ];
    }

    #[DataProvider('invalidNames')]
    public function test_invalid_names_are_rejected_without_creating_a_customer(string $name, string $message): void
    {
        $this->actingAs(User::factory()->create());

        $this->from(route('customers.create'))
            ->post(route('customers.store'), $this->customerData(['full_name' => $name]))
            ->assertRedirect(route('customers.create'))
            ->assertSessionHasErrors(['full_name' => $message]);

        $this->assertDatabaseCount('customers', 0);
    }

    public static function invalidPhones(): array
    {
        return [
            'required' => [null, 'The phone field is required.'],
            'wrong prefix' => ['1912345678', 'The phone field must start with one of the following: 0.'],
            'six digits' => ['091234', 'The phone field must be 10 digits.'],
            'eight digits' => ['09123456', 'The phone field must be 10 digits.'],
            'nine digits' => ['091234567', 'The phone field must be 10 digits.'],
            'too long' => ['09123456789', 'The phone field must be 10 digits.'],
            'letters' => ['09123a5678', 'The phone field must be 10 digits.'],
            'punctuation' => ['091-234567', 'The phone field must be 10 digits.'],
        ];
    }

    #[DataProvider('invalidPhones')]
    public function test_invalid_phones_are_rejected_without_creating_a_customer(?string $phone, string $message): void
    {
        $this->actingAs(User::factory()->create());

        $this->from(route('customers.create'))
            ->post(route('customers.store'), $this->customerData(['phone' => $phone]))
            ->assertRedirect(route('customers.create'))
            ->assertSessionHasErrors(['phone' => $message]);

        $this->assertDatabaseCount('customers', 0);
    }

    public static function shortPhones(): array
    {
        return [
            'six digits' => ['091234'],
            'eight digits' => ['09123456'],
            'nine digits' => ['091234567'],
        ];
    }

    #[DataProvider('shortPhones')]
    public function test_short_phones_are_rejected_on_update_without_mutating_the_customer(string $phone): void
    {
        $this->actingAs(User::factory()->create());
        $original = $this->customerData();
        $customer = Customer::create($original);

        $this->from(route('customers.edit', $customer))
            ->put(route('customers.update', $customer), [
                ...$original,
                'full_name' => 'Changed Customer',
                'phone' => $phone,
            ])
            ->assertRedirect(route('customers.edit', $customer))
            ->assertSessionHasErrors(['phone' => 'The phone field must be 10 digits.']);

        $this->assertDatabaseHas('customers', ['id' => $customer->id, ...$original]);
        $this->assertDatabaseCount('customers', 1);
    }

    public static function emailsWithoutTopLevelDomains(): array
    {
        return [
            'provider without a suffix' => ['local@gmail'],
            'local hostname' => ['user@localhost'],
        ];
    }

    #[DataProvider('emailsWithoutTopLevelDomains')]
    public function test_email_without_a_top_level_domain_is_rejected_on_create(string $email): void
    {
        $this->actingAs(User::factory()->create());

        $this->from(route('customers.create'))
            ->post(route('customers.store'), $this->customerData(['email' => $email]))
            ->assertRedirect(route('customers.create'))
            ->assertSessionHasErrors(['email' => 'The email field must be a valid email address.']);

        $this->assertDatabaseCount('customers', 0);
    }

    #[DataProvider('emailsWithoutTopLevelDomains')]
    public function test_email_without_a_top_level_domain_is_rejected_on_update_without_mutating_the_customer(string $email): void
    {
        $this->actingAs(User::factory()->create());
        $original = $this->customerData();
        $customer = Customer::create($original);

        $this->from(route('customers.edit', $customer))
            ->put(route('customers.update', $customer), [
                ...$original,
                'full_name' => 'Changed Customer',
                'email' => $email,
            ])
            ->assertRedirect(route('customers.edit', $customer))
            ->assertSessionHasErrors(['email' => 'The email field must be a valid email address.']);

        $this->assertDatabaseHas('customers', ['id' => $customer->id, ...$original]);
        $this->assertDatabaseCount('customers', 1);
    }

    public function test_email_with_a_plus_tag_and_subdomain_is_accepted(): void
    {
        $this->actingAs(User::factory()->create());
        $data = $this->customerData(['email' => 'jamie+sales@support.example.test']);

        $this->post(route('customers.store'), $data)
            ->assertRedirect(route('customers.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('customers', $data);
    }

    public static function uniqueFields(): array
    {
        return ['email' => ['email'], 'phone' => ['phone']];
    }

    #[DataProvider('uniqueFields')]
    public function test_another_customers_email_or_phone_cannot_be_reused_on_create(string $field): void
    {
        $this->actingAs(User::factory()->create());
        $existing = Customer::create($this->customerData());
        $data = $this->customerData([
            'full_name' => 'Another Customer',
            'email' => 'another@example.test',
            'phone' => '0912345679',
            $field => $existing->$field,
        ]);

        $this->from(route('customers.create'))
            ->post(route('customers.store'), $data)
            ->assertRedirect(route('customers.create'))
            ->assertSessionHasErrors([$field => "The {$field} has already been taken."]);

        $this->assertDatabaseCount('customers', 1);
    }

    public function test_a_customer_can_keep_their_own_email_and_phone_when_updated(): void
    {
        $this->actingAs(User::factory()->create());
        $customer = Customer::create($this->customerData());
        $data = $this->customerData(['full_name' => 'Updated Customer']);

        $this->put(route('customers.update', $customer), $data)
            ->assertRedirect(route('customers.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('customers', ['id' => $customer->id, ...$data]);
        $this->assertDatabaseCount('customers', 1);
    }

    #[DataProvider('uniqueFields')]
    public function test_another_customers_email_or_phone_cannot_be_reused_on_update(string $field): void
    {
        $this->actingAs(User::factory()->create());
        $existing = Customer::create($this->customerData());
        $original = $this->customerData([
            'full_name' => 'Another Customer',
            'email' => 'another@example.test',
            'phone' => '0912345679',
        ]);
        $customer = Customer::create($original);

        $this->from(route('customers.edit', $customer))
            ->put(route('customers.update', $customer), [...$original, $field => $existing->$field])
            ->assertRedirect(route('customers.edit', $customer))
            ->assertSessionHasErrors([$field => "The {$field} has already been taken."]);

        $this->assertDatabaseHas('customers', ['id' => $customer->id, ...$original]);
        $this->assertDatabaseCount('customers', 2);
    }

    public function test_phone_errors_render_inline_once_without_losing_entered_values(): void
    {
        $this->actingAs(User::factory()->create());
        $data = $this->customerData(['phone' => '09badphone']);
        $message = 'The phone field must be 10 digits.';

        $this->from(route('customers.create'))
            ->post(route('customers.store'), $data)
            ->assertRedirect(route('customers.create'))
            ->assertSessionHasErrors(['phone' => $message])
            ->assertSessionHasInput('full_name', $data['full_name'])
            ->assertSessionHasInput('email', $data['email'])
            ->assertSessionHasInput('phone', $data['phone']);

        $response = $this->withCookie(config('session.cookie'), session()->getId())
            ->get(route('customers.create'))
            ->assertOk()
            ->assertSee('novalidate', false)
            ->assertDontSee('data-validation-summary', false)
            ->assertSeeText($message)
            ->assertSee('id="phone-error"', false)
            ->assertSee('id="phone-help"', false)
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('value="'.$data['phone'].'"', false);

        $this->assertSame(1, substr_count($response->getContent(), $message));
        $this->assertDatabaseCount('customers', 0);
    }

    private function customerData(array $overrides = []): array
    {
        return array_replace([
            'full_name' => 'Jamie Cruz',
            'email' => 'jamie@example.test',
            'phone' => '0912345678',
        ], $overrides);
    }
}
