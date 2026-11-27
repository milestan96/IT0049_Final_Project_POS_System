<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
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

    public function test_staff_can_sign_in_and_record_a_sale_that_deducts_stock(): void
    {
        $staff = User::factory()->create(['username' => 'cashier']);
        $customer = Customer::create([
            'full_name' => 'Jamie Customer',
            'email' => 'jamie@example.test',
            'phone' => '555-0100',
        ]);
        $product = $this->createProduct(stock: 4);

        $this->post(route('login.store'), [
            'username' => 'cashier',
            'password' => 'password',
        ])->assertRedirect(route('products.index'));

        $this->post(route('sales.store'), [
            'product_id' => $product->id,
            'customer_id' => $customer->id,
            'quantity' => 2,
            'payment_method' => 'cash',
            'amount_paid' => '30.00',
        ])->assertRedirect(route('sales.index'));

        $this->assertSame(2, $product->fresh()->stock);
        $this->assertDatabaseHas('sales', [
            'product_id' => $product->id,
            'customer_id' => $customer->id,
            'user_id' => $staff->id,
            'quantity' => 2,
            'total' => '25.00',
            'change_amount' => '5.00',
        ]);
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
                'payment_method' => 'cash',
                'amount_paid' => '100.00',
            ])
            ->assertRedirect(route('sales.create'))
            ->assertSessionHasErrors('quantity');

        $this->assertSame(2, $product->fresh()->stock);
        $this->assertSame(0, Sale::count());
    }

    public function test_sale_is_rejected_when_payment_does_not_cover_the_total(): void
    {
        $staff = User::factory()->create();
        $product = $this->createProduct(stock: 2);

        $this->actingAs($staff)
            ->from(route('sales.create'))
            ->post(route('sales.store'), [
                'product_id' => $product->id,
                'quantity' => 1,
                'payment_method' => 'cash',
                'amount_paid' => '10.00',
            ])
            ->assertRedirect(route('sales.create'))
            ->assertSessionHasErrors('amount_paid');

        $this->assertSame(2, $product->fresh()->stock);
        $this->assertSame(0, Sale::count());
    }

    public function test_archived_products_cannot_be_sold(): void
    {
        $staff = User::factory()->create();
        $product = $this->createProduct(stock: 3);
        $product->update(['is_active' => false]);

        $this->actingAs($staff)
            ->from(route('sales.create'))
            ->post(route('sales.store'), [
                'product_id' => $product->id,
                'quantity' => 1,
                'payment_method' => 'cash',
                'amount_paid' => '12.50',
            ])
            ->assertRedirect(route('sales.create'))
            ->assertSessionHasErrors('product_id');

        $this->assertSame(3, $product->fresh()->stock);
        $this->assertSame(0, Sale::count());
    }

    public function test_staff_and_customer_crud_pages_render_and_passwords_are_hashed(): void
    {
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
            'phone' => '555-0100',
        ])->assertRedirect(route('customers.index'));

        $customer = Customer::query()->where('email', 'jamie@example.test')->firstOrFail();
        $this->put(route('customers.update', $customer), [
            'full_name' => 'Jamie Updated',
            'email' => 'jamie@example.test',
            'phone' => '555-0101',
        ])->assertRedirect(route('customers.index'));
        $this->assertSame('Jamie Updated', $customer->fresh()->full_name);
        $this->delete(route('customers.destroy', $customer))->assertRedirect(route('customers.index'));
        $this->assertDatabaseMissing('customers', ['id' => $customer->id]);

        $this->post(route('staff.store'), [
            'username' => 'new-cashier',
            'full_name' => 'New Cashier',
            'email' => 'cashier@example.test',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
            'role' => 'cashier',
        ])->assertRedirect(route('staff.index'));

        $newStaff = User::query()->where('username', 'new-cashier')->firstOrFail();
        $this->assertTrue(Hash::check('secret-password', $newStaff->password));

        $this->put(route('staff.update', $newStaff), [
            'username' => 'new-cashier',
            'full_name' => 'Updated Cashier',
            'email' => 'cashier@example.test',
            'role' => 'admin',
        ])->assertRedirect(route('staff.index'));
        $this->assertSame('Updated Cashier', $newStaff->fresh()->full_name);
        $this->assertTrue(Hash::check('secret-password', $newStaff->fresh()->password));
        $this->delete(route('staff.destroy', $newStaff))->assertRedirect(route('staff.index'));
        $this->assertFalse($newStaff->fresh()->is_active);
        $this->patch(route('staff.restore', $newStaff))->assertRedirect(route('staff.index'));
        $this->assertTrue($newStaff->fresh()->is_active);
    }

    public function test_staff_avatar_upload_rejects_non_image_files(): void
    {
        $this->actingAs(User::factory()->create())
            ->from(route('staff.create'))
            ->post(route('staff.store'), [
                'username' => 'bad-upload',
                'full_name' => 'Bad Upload',
                'email' => 'bad-upload@example.test',
                'password' => 'secret-password',
                'password_confirmation' => 'secret-password',
                'role' => 'cashier',
                'avatar' => UploadedFile::fake()->create('avatar.jpg', 10, 'text/plain'),
            ])
            ->assertRedirect(route('staff.create'))
            ->assertSessionHasErrors('avatar');
    }

    private function createProduct(int $stock): Product
    {
        return Product::create([
            'name' => 'Coffee',
            'sku' => 'COF-'.$stock,
            'category' => 'Drinks',
            'price' => '12.50',
            'stock' => $stock,
            'is_active' => true,
        ]);
    }
}
