<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Carbon\CarbonImmutable;
use DOMDocument;
use DOMXPath;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PosWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_management_pages_require_staff_authentication(): void
    {
        $this->get(route('products.index'))->assertRedirect(route('login'));
        $this->get(route('customers.index'))->assertRedirect(route('login'));
        $this->get(route('sales.index'))->assertRedirect(route('login'));
        $this->get(route('staff.index'))->assertRedirect(route('login'));
    }

    public function test_record_forms_open_on_separate_create_and_edit_urls(): void
    {
        $staff = User::factory()->create();
        $customer = Customer::create([
            'full_name' => 'Avery Customer',
            'email' => 'avery@example.test',
        ]);
        $product = $this->createProduct(stock: 2);
        $this->actingAs($staff);

        foreach (['products' => $product, 'customers' => $customer, 'staff' => $staff] as $resource => $record) {
            $this->get(route($resource.'.index'))
                ->assertOk()
                ->assertSee('href="'.route($resource.'.create').'"', false)
                ->assertSee('href="'.route($resource.'.edit', $record).'"', false);

            $this->get(route($resource.'.create'))
                ->assertOk()
                ->assertSee('action="'.route($resource.'.store').'"', false)
                ->assertDontSee('<dialog', false);

            $this->get(route($resource.'.edit', $record))
                ->assertOk()
                ->assertSee('action="'.route($resource.'.update', $record).'"', false)
                ->assertDontSee('<dialog', false);
        }
    }

    public function test_invalid_customer_input_shows_only_field_errors_and_keeps_entered_values(): void
    {
        $this->actingAs(User::factory()->create());
        $message = 'The email field must be a valid email address.';

        $this->from(route('customers.create'))
            ->post(route('customers.store'), [
                'full_name' => 'Avery Saved',
                'email' => 'not-an-email',
                'phone' => '0912345678',
            ])
            ->assertRedirect(route('customers.create'))
            ->assertSessionHasErrors(['email' => $message])
            ->assertSessionHasInput('full_name', 'Avery Saved')
            ->assertSessionHasInput('email', 'not-an-email');

        $response = $this->withCookie(config('session.cookie'), session()->getId())
            ->get(route('customers.create'))
            ->assertOk()
            ->assertSeeText($message)
            ->assertDontSee('data-validation-summary', false)
            ->assertSee('id="email-error"', false)
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('value="Avery Saved"', false)
            ->assertSee('value="not-an-email"', false);
        $this->assertSame(1, substr_count($response->getContent(), $message));
        $this->assertDatabaseCount('customers', 0);
    }

    public function test_staff_can_sign_in_and_record_a_sale_that_deducts_stock(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-27 12:30:00'));
        $staff = User::factory()->create(['username' => 'cashier', 'full_name' => 'Jamie Cashier']);
        $customer = Customer::create([
            'full_name' => 'Jamie Customer',
            'email' => 'jamie@example.test',
            'phone' => '555-0100',
        ]);
        $product = $this->createProduct(stock: 4);

        $this->post(route('login.store'), [
            'username' => 'cashier',
            'password' => 'password',
        ])->assertRedirect(route('home'));

        $this->post(route('sales.store'), [
            'product_id' => $product->id,
            'customer_id' => $customer->id,
            'quantity' => 2,
        ])->assertRedirect(route('sales.index'));

        $this->assertSame(2, $product->fresh()->stock_quantity);
        $this->assertDatabaseHas('sales', [
            'product_id' => $product->id,
            'customer_id' => $customer->id,
            'sold_by' => $staff->id,
            'quantity' => 2,
            'total_price' => '25.00',
            'created_at' => '2026-11-27 12:30:00',
        ]);

        $this->get(route('sales.index'))
            ->assertOk()
            ->assertSeeText('Coffee')
            ->assertSeeText('Jamie Customer')
            ->assertSeeText('Jamie Cashier')
            ->assertSeeText('$25.00')
            ->assertSeeText('Nov 27, 2026');
    }

    public function test_sales_cards_keep_transaction_information_and_native_expandable_details(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-27 12:30:00'));
        $staff = User::factory()->create(['full_name' => 'Card Cashier']);
        $customer = Customer::create([
            'full_name' => 'Card Customer',
            'email' => 'card-customer@example.test',
        ]);
        $product = $this->createProduct(stock: 10);
        $sale = Sale::create([
            'product_id' => $product->id,
            'customer_id' => $customer->id,
            'sold_by' => $staff->id,
            'quantity' => 7,
            'total_price' => '87.50',
        ]);

        $response = $this->actingAs($staff)->get(route('sales.index'))->assertOk();
        $document = new DOMDocument;
        $previousErrors = libxml_use_internal_errors(true);

        try {
            $document->loadHTML($response->getContent());
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrors);
        }

        $xpath = new DOMXPath($document);
        $card = $xpath->query('//article[@data-sale-id="'.$sale->id.'"]')->item(0);
        $this->assertNotNull($card);

        foreach (['#'.$sale->id, 'Coffee', 'Card Customer', 'Card Cashier'] as $value) {
            $this->assertStringContainsString($value, $card->textContent);
        }

        $details = $xpath->query('.//details', $card)->item(0);
        $this->assertNotNull($details);
        $summary = $xpath->query('./summary', $details)->item(0);
        $this->assertNotNull($summary);
        $this->assertNotSame('', trim($summary->textContent));
        $this->assertFalse($details->hasAttribute('open'));

        foreach (['Product:' => 'Coffee', 'Customer:' => 'Card Customer', 'Staff:' => 'Card Cashier'] as $label => $value) {
            $field = $xpath->query('.//dl[not(ancestor::details)]/div[dt[normalize-space(.)="'.$label.'"]]/dd', $card)->item(0);
            $this->assertNotNull($field);
            $this->assertSame($value, trim($field->textContent));
        }

        foreach (['Quantity:' => '7', 'Total:' => '$87.50', 'Date:' => 'Nov 27, 2026 12:30 PM'] as $label => $value) {
            $field = $xpath->query('./dl/div[dt[normalize-space(.)="'.$label.'"]]/dd', $details)->item(0);
            $this->assertNotNull($field);
            $this->assertSame($value, trim($field->textContent));
        }
    }

    public function test_sales_are_listed_by_ascending_transaction_id_across_pages(): void
    {
        $staff = User::factory()->create();
        $product = $this->createProduct(stock: 20);
        $baseTime = CarbonImmutable::parse('2026-11-27 12:00:00');
        $transactionIds = [];

        for ($index = 0; $index < 17; $index++) {
            $this->travelTo($baseTime->addMinutes(($index * 7) % 17));
            $transactionIds[] = $this->createSale($product, $staff)->id;
        }

        $firstPage = $this->actingAs($staff)->get(route('sales.index'))->assertOk();
        $secondPage = $this->get(route('sales.index', ['page' => 2]))->assertOk();

        $this->assertSame(
            array_slice($transactionIds, 0, 15),
            $firstPage->viewData('sales')->getCollection()->pluck('id')->all(),
        );
        $this->assertSame(
            array_slice($transactionIds, 15),
            $secondPage->viewData('sales')->getCollection()->pluck('id')->all(),
        );
    }

    public function test_sale_is_rejected_when_requested_quantity_exceeds_stock(): void
    {
        $staff = User::factory()->create();
        $product = $this->createProduct(stock: 2);

        $this->actingAs($staff)
            ->from(route('sales.create'))
            ->post(route('sales.store'), [
                'product_id' => $product->id,
                'quantity' => 3,
            ])
            ->assertRedirect(route('sales.create'))
            ->assertSessionHasErrors(['quantity' => 'Only 2 unit(s) are in stock.']);

        $this->assertSame(2, $product->fresh()->stock_quantity);
        $this->assertSame(0, Sale::count());
    }

    public function test_sale_can_be_recorded_without_a_customer(): void
    {
        $staff = User::factory()->create();
        $product = $this->createProduct(stock: 2);

        $this->actingAs($staff)
            ->post(route('sales.store'), [
                'product_id' => $product->id,
                'quantity' => 1,
            ])
            ->assertRedirect(route('sales.index'));

        $this->assertSame(1, $product->fresh()->stock_quantity);
        $this->assertDatabaseHas('sales', [
            'product_id' => $product->id,
            'customer_id' => null,
            'sold_by' => $staff->id,
            'quantity' => 1,
            'total_price' => '12.50',
        ]);
        $this->get(route('sales.index'))->assertOk()->assertSeeText('Walk-in');
    }

    public function test_sale_is_rejected_when_quantity_is_zero(): void
    {
        $staff = User::factory()->create();
        $product = $this->createProduct(stock: 3);

        $this->actingAs($staff)
            ->from(route('sales.create'))
            ->post(route('sales.store'), [
                'product_id' => $product->id,
                'quantity' => 0,
            ])
            ->assertRedirect(route('sales.create'))
            ->assertSessionHasErrors('quantity');

        $this->assertSame(3, $product->fresh()->stock_quantity);
        $this->assertSame(0, Sale::count());
    }

    public function test_sale_is_rejected_when_total_exceeds_database_precision(): void
    {
        $staff = User::factory()->create();
        $product = $this->createProduct(stock: 2);
        $product->update(['price' => '99999999.99']);

        $this->actingAs($staff)
            ->from(route('sales.create'))
            ->post(route('sales.store'), [
                'product_id' => $product->id,
                'quantity' => 2,
            ])
            ->assertRedirect(route('sales.create'))
            ->assertSessionHasErrors(['quantity' => 'The sale total cannot exceed 99,999,999.99.']);

        $this->assertSame(2, $product->fresh()->stock_quantity);
        $this->assertDatabaseCount('sales', 0);
    }

    public function test_staff_and_customer_crud_pages_render_and_passwords_are_hashed(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());

        $this->get(route('products.index'))->assertOk();
        $this->get(route('customers.index'))->assertOk();
        $this->get(route('sales.index'))->assertOk();
        $this->get(route('staff.index'))->assertOk();
        $this->get(route('products.create'))->assertOk();
        $this->get(route('customers.create'))->assertOk();
        $this->get(route('staff.create'))->assertOk();
        $product = $this->createProduct(stock: 3);
        $this->get(route('products.edit', $product))->assertOk();
        $this->get(route('sales.create'))->assertOk();

        $this->post(route('customers.store'), [
            'full_name' => 'Jamie Customer',
            'email' => 'jamie@example.test',
            'phone' => '0912345678',
        ])->assertRedirect(route('customers.index'));

        $customer = Customer::query()->where('email', 'jamie@example.test')->firstOrFail();
        $this->put(route('customers.update', $customer), [
            'full_name' => 'Jamie Updated',
            'email' => 'jamie@example.test',
            'phone' => '0912345679',
        ])->assertRedirect(route('customers.index'));
        $this->assertSame('Jamie Updated', $customer->fresh()->full_name);
        $this->delete(route('customers.destroy', $customer))->assertRedirect(route('customers.index'));
        $this->assertDatabaseMissing('customers', ['id' => $customer->id]);

        $this->post(route('staff.store'), [
            'username' => 'new-cashier',
            'full_name' => 'New Cashier',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
            'role' => 'User',
            'profile' => $this->imageFile('staff.png'),
        ])->assertRedirect(route('staff.index'));

        $newStaff = User::query()->where('username', 'new-cashier')->firstOrFail();
        $this->assertTrue(Hash::check('secret-password', $newStaff->password));
        Storage::disk('public')->assertExists($newStaff->profile);

        $this->put(route('staff.update', $newStaff), [
            'username' => 'new-cashier',
            'full_name' => 'Updated Cashier',
            'role' => 'User',
        ])->assertRedirect(route('staff.index'));
        $this->assertSame('Updated Cashier', $newStaff->fresh()->full_name);
        $this->assertSame('User', $newStaff->fresh()->role);
        $this->assertTrue(Hash::check('secret-password', $newStaff->fresh()->password));
        $this->delete(route('staff.destroy', $newStaff))->assertRedirect(route('staff.index'));
        $this->assertModelMissing($newStaff);
        Storage::disk('public')->assertMissing($newStaff->profile);
    }

    public function test_staff_profile_upload_rejects_non_image_files(): void
    {
        Storage::fake('public');

        $this->actingAs(User::factory()->create())
            ->from(route('staff.create'))
            ->post(route('staff.store'), [
                'username' => 'bad-upload',
                'full_name' => 'Bad Upload',
                'password' => 'secret-password',
                'password_confirmation' => 'secret-password',
                'role' => 'User',
                'profile' => UploadedFile::fake()->create('avatar.jpg', 10, 'text/plain'),
            ])
            ->assertRedirect(route('staff.create'))
            ->assertSessionHasErrors('profile');

        $this->assertDatabaseMissing('users', ['username' => 'bad-upload']);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_staff_profile_image_is_saved_and_displayed(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());

        $this->post(route('staff.store'), [
            'username' => 'profile-upload',
            'full_name' => 'Profile Upload',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
            'role' => 'User',
            'profile' => $this->imageFile('profile.png'),
        ])->assertRedirect(route('staff.index'))->assertSessionHasNoErrors();

        $staff = User::query()->where('username', 'profile-upload')->firstOrFail();
        Storage::disk('public')->assertExists($staff->profile);
        $this->get(route('staff.index'))
            ->assertOk()
            ->assertSee(Storage::disk('public')->url($staff->profile));
    }

    public function test_staff_cannot_delete_their_own_account(): void
    {
        $staff = User::factory()->create();

        $this->actingAs($staff)
            ->from(route('staff.index'))
            ->delete(route('staff.destroy', $staff))
            ->assertRedirect(route('staff.index'))
            ->assertSessionHas('error', 'You cannot delete your own account.');

        $this->assertModelExists($staff);
    }

    public function test_staff_with_sales_cannot_be_deleted(): void
    {
        $operator = User::factory()->create();
        $staff = User::factory()->create();
        $sale = $this->createSale($this->createProduct(stock: 2), $staff);

        $this->actingAs($operator)
            ->from(route('staff.index'))
            ->delete(route('staff.destroy', $staff))
            ->assertRedirect(route('staff.index'))
            ->assertSessionHas('error', 'This staff member has sales history and cannot be deleted.');

        $this->assertModelExists($staff);
        $this->assertModelExists($sale);
        $this->assertSame($staff->id, $sale->fresh()->sold_by);
    }

    public function test_products_can_be_created_updated_and_deleted_with_the_database_fields(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());

        $this->post(route('products.store'), [
            'name' => 'Tea',
            'price' => '5.25',
            'stock_quantity' => 6,
            'image' => $this->imageFile('tea.png'),
        ])->assertRedirect(route('products.index'))->assertSessionHasNoErrors();

        $product = Product::query()->where('name', 'Tea')->firstOrFail();
        $this->assertSame(6, $product->stock_quantity);
        $this->assertSame('5.25', $product->price);
        Storage::disk('public')->assertExists($product->image);
        $this->get(route('products.index'))->assertOk()->assertSee(Storage::disk('public')->url($product->image));

        $this->put(route('products.update', $product), [
            'name' => 'Green Tea',
            'price' => '6.50',
            'stock_quantity' => 8,
        ])->assertRedirect(route('products.index'))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Green Tea',
            'price' => '6.50',
            'stock_quantity' => 8,
        ]);

        $this->delete(route('products.destroy', $product))->assertRedirect(route('products.index'));

        $this->assertModelMissing($product);
        Storage::disk('public')->assertMissing($product->image);
    }

    public function test_products_with_sales_cannot_be_deleted(): void
    {
        $staff = User::factory()->create();
        $product = $this->createProduct(stock: 2);
        $sale = $this->createSale($product, $staff);

        $this->actingAs($staff)
            ->from(route('products.index'))
            ->delete(route('products.destroy', $product))
            ->assertRedirect(route('products.index'))
            ->assertSessionHas('error', 'This product has sales history and cannot be deleted.');

        $this->assertModelExists($product);
        $this->assertModelExists($sale);
        $this->assertSame($product->id, $sale->fresh()->product_id);
    }

    public function test_staff_can_sign_out_without_a_remember_token_column(): void
    {
        $staff = User::factory()->create();

        $this->actingAs($staff)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertModelExists($staff);
    }

    public function test_pos_workflow_works_with_only_the_existing_database_columns(): void
    {
        $columns = [
            'sales' => ['id', 'product_id', 'customer_id', 'sold_by', 'quantity', 'total_price', 'created_at'],
            'products' => ['id', 'name', 'price', 'stock_quantity', 'image', 'created_at'],
            'customers' => ['id', 'full_name', 'email', 'phone', 'created_at'],
            'users' => ['id', 'username', 'password', 'full_name', 'role', 'created_at', 'profile'],
        ];

        foreach ($columns as $tableName => $requiredColumns) {
            $unusedColumns = array_values(array_diff(Schema::getColumnListing($tableName), $requiredColumns));

            foreach (Schema::getIndexes($tableName) as $index) {
                if (! $index['primary'] && array_intersect($index['columns'], $unusedColumns) !== []) {
                    Schema::table($tableName, function (Blueprint $table) use ($index): void {
                        $table->dropIndex($index['name']);
                    });
                }
            }

            if ($unusedColumns !== []) {
                Schema::table($tableName, function (Blueprint $table) use ($unusedColumns): void {
                    $table->dropColumn($unusedColumns);
                });
            }
        }

        $staff = User::factory()->create(['username' => 'minimal-schema']);

        $this->post(route('login.store'), [
            'username' => 'minimal-schema',
            'password' => 'password',
            'remember' => '1',
        ])->assertRedirect(route('home'))->assertSessionHasNoErrors();

        $this->post(route('customers.store'), [
            'full_name' => 'Minimal Customer',
            'email' => 'minimal@example.test',
            'phone' => '0912345678',
        ])->assertRedirect(route('customers.index'))->assertSessionHasNoErrors();
        $customer = Customer::query()->where('email', 'minimal@example.test')->firstOrFail();

        $this->put(route('customers.update', $customer), [
            'full_name' => 'Updated Minimal Customer',
            'email' => 'minimal@example.test',
            'phone' => '0912345679',
        ])->assertRedirect(route('customers.index'))->assertSessionHasNoErrors();

        $this->post(route('products.store'), [
            'name' => 'Minimal Product',
            'price' => '4.00',
            'stock_quantity' => 5,
        ])->assertRedirect(route('products.index'))->assertSessionHasNoErrors();
        $product = Product::query()->where('name', 'Minimal Product')->firstOrFail();

        $this->put(route('products.update', $product), [
            'name' => 'Updated Minimal Product',
            'price' => '4.50',
            'stock_quantity' => 5,
        ])->assertRedirect(route('products.index'))->assertSessionHasNoErrors();

        $this->post(route('staff.store'), [
            'username' => 'minimal-new-staff',
            'full_name' => 'Minimal Staff',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
            'role' => 'User',
        ])->assertRedirect(route('staff.index'))->assertSessionHasNoErrors();
        $newStaff = User::query()->where('username', 'minimal-new-staff')->firstOrFail();

        $this->put(route('staff.update', $newStaff), [
            'username' => 'minimal-new-staff',
            'full_name' => 'Updated Minimal Staff',
            'role' => 'User',
        ])->assertRedirect(route('staff.index'))->assertSessionHasNoErrors();

        $this->post(route('sales.store'), [
            'product_id' => $product->id,
            'customer_id' => $customer->id,
            'quantity' => 2,
        ])->assertRedirect(route('sales.index'))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('sales', [
            'product_id' => $product->id,
            'customer_id' => $customer->id,
            'sold_by' => $staff->id,
            'quantity' => 2,
            'total_price' => '9.00',
        ]);
        $this->assertSame(3, $product->fresh()->stock_quantity);
        $this->assertSame('Updated Minimal Customer', $customer->fresh()->full_name);
        $this->assertSame('Updated Minimal Staff', $newStaff->fresh()->full_name);
        $this->get(route('sales.index'))->assertOk()->assertSeeText('Updated Minimal Product');
        $this->get(route('staff.index'))->assertOk()->assertSeeText('Updated Minimal Staff');
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    private function createProduct(int $stock): Product
    {
        return Product::create([
            'name' => 'Coffee',
            'price' => '12.50',
            'stock_quantity' => $stock,
        ]);
    }

    private function createSale(Product $product, User $staff): Sale
    {
        return Sale::create([
            'product_id' => $product->id,
            'sold_by' => $staff->id,
            'quantity' => 1,
            'total_price' => '12.50',
        ]);
    }

    private function imageFile(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            $name,
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+j0ioAAAAASUVORK5CYII='),
        );
    }
}
