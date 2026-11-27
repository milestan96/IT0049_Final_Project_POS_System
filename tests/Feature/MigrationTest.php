<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_migrating_an_imported_database_preserves_existing_tables_and_records(): void
    {
        $staff = User::factory()->create();
        $customer = Customer::create([
            'full_name' => 'Existing Customer',
            'email' => 'existing@example.test',
        ]);
        $product = Product::create([
            'name' => 'Existing Product',
            'price' => '12.50',
            'stock_quantity' => 4,
        ]);
        $sale = Sale::create([
            'product_id' => $product->id,
            'customer_id' => $customer->id,
            'sold_by' => $staff->id,
            'quantity' => 1,
            'total_price' => '12.50',
        ]);
        $existingSchemas = [];

        foreach (['users', 'customers', 'products', 'sales'] as $table) {
            $existingSchemas[$table] = Schema::getColumns($table);
        }

        $infrastructureTables = ['sessions', 'password_reset_tokens', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs'];

        foreach ($infrastructureTables as $table) {
            Schema::drop($table);
        }

        Schema::drop('migrations');

        $this->artisan('migrate', ['--force' => true, '--no-interaction' => true])->assertExitCode(0);

        foreach ($existingSchemas as $table => $columns) {
            $this->assertSame($columns, Schema::getColumns($table));
        }

        foreach ([$staff, $customer, $product, $sale] as $record) {
            $this->assertDatabaseHas($record->getTable(), $record->getRawOriginal());
        }

        foreach ($infrastructureTables as $table) {
            $this->assertTrue(Schema::hasTable($table));
        }

        foreach ([
            '0001_01_01_000000_create_users_table',
            '2026_11_25_210224_create_products_table',
            '2026_11_25_210228_create_customers_table',
            '2026_11_25_210232_create_sales_table',
        ] as $migration) {
            $this->assertDatabaseMissing('migrations', ['migration' => $migration]);
        }

        $this->artisan('migrate', ['--force' => true, '--no-interaction' => true])->assertExitCode(0);
        $this->assertDatabaseCount('sales', 1);
    }

    public function test_rolling_back_sessions_does_not_remove_users_or_password_reset_tokens(): void
    {
        $staff = User::factory()->create();
        $sessionMigration = collect(glob(database_path('migrations/*_create_sessions_table.php')))->sole();

        $this->artisan('migrate:rollback', [
            '--path' => [$sessionMigration],
            '--realpath' => true,
            '--force' => true,
            '--no-interaction' => true,
        ])->assertExitCode(0);

        $this->assertFalse(Schema::hasTable('sessions'));
        $this->assertModelExists($staff);
        $this->assertTrue(Schema::hasTable('password_reset_tokens'));
    }
}
