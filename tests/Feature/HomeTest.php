<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_from_home_and_about(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get('/about')->assertRedirect(route('login'));
    }

    public function test_normal_pages_keep_subtle_card_borders_without_preview_controls(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/about')
            ->assertOk()
            ->assertSee('data-card-borders="subtle"', false)
            ->assertDontSee('data-card-preview', false);

        $this->get('/about?card_borders=none')
            ->assertOk()
            ->assertSee('data-card-borders="subtle"', false)
            ->assertDontSee('data-card-preview', false);
    }

    public function test_card_border_preview_can_compare_options_and_exit_to_the_normal_page(): void
    {
        $response = $this->actingAs(User::factory()->create())
            ->get('/about?preview=cards&card_borders=none')
            ->assertOk()
            ->assertSee('data-card-borders="none"', false)
            ->assertSeeText('Card border preview');
        $links = $this->cardPreviewLinks($response->getContent());

        $this->assertSame(['Subtle border', 'No border', 'Exit preview'], array_keys($links));
        $this->assertSame(url('/about').'?preview=cards&card_borders=subtle', $links['Subtle border']['url']);
        $this->assertSame(url('/about').'?preview=cards&card_borders=none', $links['No border']['url']);
        $this->assertSame('', $links['Subtle border']['current']);
        $this->assertSame('page', $links['No border']['current']);
        $this->assertSame(url('/about'), $links['Exit preview']['url']);
    }

    public function test_card_border_preview_preserves_other_query_parameters(): void
    {
        $response = $this->actingAs(User::factory()->create())
            ->get('/about?page=2&search=coffee&preview=cards&card_borders=subtle')
            ->assertOk();
        $links = $this->cardPreviewLinks($response->getContent());

        parse_str(parse_url($links['No border']['url'], PHP_URL_QUERY), $borderlessQuery);
        $this->assertSame([
            'page' => '2',
            'search' => 'coffee',
            'preview' => 'cards',
            'card_borders' => 'none',
        ], $borderlessQuery);
        $this->assertSame('page', $links['Subtle border']['current']);
        $this->assertSame('', $links['No border']['current']);

        parse_str(parse_url($links['Exit preview']['url'], PHP_URL_QUERY), $exitQuery);
        $this->assertSame(['page' => '2', 'search' => 'coffee'], $exitQuery);
    }

    public function test_home_shows_the_actual_product_customer_user_and_sale_counts(): void
    {
        $staff = User::factory()->create();

        foreach (['First Customer', 'Second Customer'] as $index => $name) {
            Customer::create([
                'full_name' => $name,
                'email' => 'customer-'.$index.'@example.test',
            ]);
        }

        foreach (['Coffee', 'Tea', 'Water'] as $name) {
            $product = Product::create([
                'name' => $name,
                'price' => '10.00',
                'stock_quantity' => 10,
            ]);
        }

        for ($index = 0; $index < 4; $index++) {
            Sale::create([
                'product_id' => $product->id,
                'sold_by' => $staff->id,
                'quantity' => 1,
                'total_price' => '10.00',
            ]);
        }

        $this->actingAs($staff)
            ->get('/')
            ->assertOk()
            ->assertViewIs('pages.main.home')
            ->assertViewHasAll([
                'productCount' => 3,
                'customerCount' => 2,
                'userCount' => 1,
                'saleCount' => 4,
            ]);
    }

    public function test_about_renders_the_shared_navigation_and_post_logout_control(): void
    {
        $staff = User::factory()->create();
        $response = $this->actingAs($staff)
            ->get('/about')
            ->assertOk()
            ->assertViewIs('pages.main.about');
        $document = new DOMDocument;
        $previousErrors = libxml_use_internal_errors(true);

        try {
            $document->loadHTML($response->getContent());
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrors);
        }

        $xpath = new DOMXPath($document);
        $expectedLinks = [
            'Home' => url('/'),
            'About' => url('/about'),
            'Customers' => route('customers.index'),
            'Users' => route('staff.index'),
            'Products' => route('products.index'),
            'Sales' => route('sales.index'),
        ];
        $actualLinks = [];

        foreach ($xpath->query('//*[@id="main-nav"]//a') as $link) {
            $label = trim($link->textContent);

            if (array_key_exists($label, $expectedLinks)) {
                $actualLinks[$label] = $link->getAttribute('href');
            }
        }

        $this->assertSame($expectedLinks, $actualLinks);
        $account = $xpath->query('//*[@id="main-nav"]//a[@title="Account information"]')->item(0);
        $this->assertNotNull($account);
        $this->assertSame(route('staff.edit', $staff), $account->getAttribute('href'));
        $this->assertStringContainsString($staff->full_name, $account->textContent);
        $this->assertStringContainsString($staff->role, $account->textContent);
        $logout = $xpath->query('//*[@id="main-nav"]//form[@method="POST"]')->item(0);
        $this->assertNotNull($logout);
        $this->assertSame(route('logout'), $logout->getAttribute('action'));
        $this->assertSame('Logout', trim($logout->textContent));
        $logoutButton = $xpath->query('./button[@aria-label="Logout"]', $logout)->item(0);
        $this->assertNotNull($logoutButton);
    }

    /**
     * @return array<string, array{url: string, current: string}>
     */
    private function cardPreviewLinks(string $html): array
    {
        $document = new DOMDocument;
        $previousErrors = libxml_use_internal_errors(true);

        try {
            $document->loadHTML($html);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrors);
        }

        $xpath = new DOMXPath($document);
        $links = [];

        foreach ($xpath->query('//*[@data-card-preview]//a') as $link) {
            $links[trim($link->textContent)] = [
                'url' => $link->getAttribute('href'),
                'current' => $link->getAttribute('aria-current'),
            ];
        }

        return $links;
    }
}
