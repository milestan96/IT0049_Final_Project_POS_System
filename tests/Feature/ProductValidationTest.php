<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProductValidationTest extends TestCase
{
    use RefreshDatabase;

    public static function validProducts(): array
    {
        return [
            'minimum values' => [['name' => 'AB', 'price' => '0', 'stock_quantity' => 0]],
            'punctuation and model numbers' => [['name' => 'USB-C Hub (7-in-1)', 'price' => '120.50', 'stock_quantity' => 12]],
            'one decimal place' => [['name' => 'RTX 4060 Ti 8GB', 'price' => '12.5', 'stock_quantity' => 5]],
            'maximum values' => [['name' => str_repeat('A', 100), 'price' => '99999999.99', 'stock_quantity' => 2147483647]],
        ];
    }

    #[DataProvider('validProducts')]
    public function test_valid_product_values_are_saved_without_person_name_restrictions(array $data): void
    {
        $this->actingAs(User::factory()->create());

        $this->post(route('products.store'), $data)
            ->assertRedirect(route('products.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('products', $data);
        $this->assertDatabaseCount('products', 1);
    }

    public static function invalidProducts(): array
    {
        return [
            'name required' => ['name', '', 'The name field is required.'],
            'name string' => ['name', ['invalid'], 'The name field must be a string.'],
            'name too short' => ['name', 'X', 'The name field must be at least 2 characters.'],
            'name too long' => ['name', str_repeat('A', 101), 'The name field must not be greater than 100 characters.'],
            'price required' => ['price', null, 'The price field is required.'],
            'price numeric' => ['price', 'free', 'The price field must be a number.'],
            'price decimal places' => ['price', '12.345', 'The price field must have 0-2 decimal places.'],
            'price negative' => ['price', '-0.01', 'The price field must be at least 0.'],
            'price too large' => ['price', '100000000.00', 'The price field must not be greater than 99999999.99.'],
            'stock required' => ['stock_quantity', null, 'The stock quantity field is required.'],
            'stock numeric' => ['stock_quantity', 'many', 'The stock quantity field must be an integer.'],
            'stock fractional' => ['stock_quantity', '1.5', 'The stock quantity field must be an integer.'],
            'stock negative' => ['stock_quantity', -1, 'The stock quantity field must be at least 0.'],
            'stock too large' => ['stock_quantity', 2147483648, 'The stock quantity field must not be greater than 2147483647.'],
        ];
    }

    #[DataProvider('invalidProducts')]
    public function test_invalid_product_values_are_rejected_without_creating_records(string $field, mixed $value, string $message): void
    {
        $this->actingAs(User::factory()->create());

        $this->from(route('products.create'))
            ->post(route('products.store'), $this->productData([$field => $value]))
            ->assertRedirect(route('products.create'))
            ->assertSessionHasErrors([$field => $message]);

        $this->assertDatabaseCount('products', 0);
    }

    public function test_invalid_update_preserves_product_fields_and_existing_image(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());
        $original = $this->productData(['image' => 'products/original.png']);
        $product = Product::create($original);
        Storage::disk('public')->put($original['image'], self::pngContents());

        $this->from(route('products.edit', $product))
            ->put(route('products.update', $product), $this->productData([
                'name' => 'X',
                'price' => '-1',
                'stock_quantity' => -1,
            ]))
            ->assertRedirect(route('products.edit', $product))
            ->assertSessionHasErrors(['name', 'price', 'stock_quantity']);

        $this->assertDatabaseHas('products', ['id' => $product->id, ...$original]);
        $this->assertDatabaseCount('products', 1);
        Storage::disk('public')->assertExists($original['image']);
    }

    public function test_validation_feedback_renders_only_inline_with_old_input(): void
    {
        $this->actingAs(User::factory()->create());
        $data = $this->productData(['price' => '12.345']);
        $message = 'The price field must have 0-2 decimal places.';

        $this->from(route('products.create'))
            ->post(route('products.store'), $data)
            ->assertRedirect(route('products.create'))
            ->assertSessionHasErrors(['price' => $message])
            ->assertSessionHasInput('name', $data['name'])
            ->assertSessionHasInput('price', $data['price'])
            ->assertSessionHasInput('stock_quantity', $data['stock_quantity']);

        $response = $this->withCookie(config('session.cookie'), session()->getId())
            ->get(route('products.create'))
            ->assertOk()
            ->assertSee('novalidate', false)
            ->assertDontSee('data-validation-summary', false)
            ->assertSeeText($message)
            ->assertSee('id="price-error"', false)
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('value="'.$data['name'].'"', false)
            ->assertSee('value="'.$data['price'].'"', false);

        $this->assertSame(1, substr_count($response->getContent(), $message));
        $this->assertDatabaseCount('products', 0);
    }

    public function test_record_forms_keep_non_validation_flash_feedback(): void
    {
        $staff = User::factory()->create();
        $this->actingAs($staff);
        $customer = Customer::create([
            'full_name' => 'Existing Customer',
            'email' => 'existing@example.test',
            'phone' => '0912345678',
        ]);
        $product = Product::create($this->productData());

        foreach (['customers' => $customer, 'staff' => $staff, 'products' => $product] as $resource => $record) {
            foreach ([route($resource.'.create'), route($resource.'.edit', $record)] as $url) {
                $this->withSession(['success' => 'Saved successfully.', 'error' => 'The action could not be completed.'])
                    ->get($url)
                    ->assertOk()
                    ->assertSeeText('Saved successfully.')
                    ->assertSeeText('The action could not be completed.')
                    ->assertDontSee('data-validation-summary', false);
            }
        }
    }

    public function test_sales_keeps_the_default_validation_summary(): void
    {
        $this->actingAs(User::factory()->create());

        $this->from(route('sales.create'))->post(route('sales.store'), [])
            ->assertRedirect(route('sales.create'))
            ->assertSessionHasErrors(['product_id', 'quantity']);

        $this->withCookie(config('session.cookie'), session()->getId())
            ->get(route('sales.create'))
            ->assertOk()
            ->assertSee('data-validation-summary', false)
            ->assertSeeText('The product id field is required.')
            ->assertSeeText('The quantity field is required.');
    }

    public function test_product_image_accepts_webp_and_stores_it(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());
        $image = UploadedFile::fake()->createWithContent(
            'product.webp',
            base64_decode('UklGRiIAAABXRUJQVlA4IBYAAAAwAQCdASoBAAEADsD+JaQAA3AAAAAA'),
        );

        $this->post(route('products.store'), $this->productData(['image' => $image]))
            ->assertRedirect(route('products.index'))
            ->assertSessionHasNoErrors();

        $product = Product::query()->firstOrFail();
        $this->assertStringEndsWith('.webp', $product->image);
        Storage::disk('public')->assertExists($product->image);
    }

    public function test_product_image_rejects_valid_image_content_with_a_disallowed_extension(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());

        $this->from(route('products.create'))
            ->post(route('products.store'), $this->productData(['image' => $this->pngFile('product.txt')]))
            ->assertRedirect(route('products.create'))
            ->assertSessionHasErrors('image');

        $this->assertDatabaseCount('products', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_product_image_rejects_images_larger_than_two_megabytes(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());

        $this->from(route('products.create'))
            ->post(route('products.store'), $this->productData(['image' => $this->pngFile('large.png')->size(2049)]))
            ->assertRedirect(route('products.create'))
            ->assertSessionHasErrors('image');

        $this->assertDatabaseCount('products', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    private function productData(array $overrides = []): array
    {
        return array_replace([
            'name' => 'USB-C Hub (7-in-1)',
            'price' => '12.50',
            'stock_quantity' => 12,
        ], $overrides);
    }

    private function pngFile(string $filename): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($filename, self::pngContents());
    }

    private static function pngContents(): string
    {
        return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+j0ioAAAAASUVORK5CYII=');
    }
}
