<?php

namespace Tests\Feature;

use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_missing_credentials_return_to_login_with_visible_field_errors(): void
    {
        $this->from(route('login'))->post(route('login.store'), [])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'username' => 'The username field is required.',
                'password' => 'The password field is required.',
            ]);

        $this->assertGuest();

        $this->withCookie(config('session.cookie'), session()->getId())
            ->get(route('login'))
            ->assertOk()
            ->assertSeeText('The username field is required.')
            ->assertSeeText('The password field is required.')
            ->assertSee('data-validation-summary', false)
            ->assertSee('id="login-errors"', false)
            ->assertDontSee('id="username-error"', false)
            ->assertSee('id="password-error"', false)
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('novalidate', false);
    }

    public function test_wrong_credentials_show_an_error_and_keep_only_the_username(): void
    {
        User::factory()->create(['username' => 'test_user', 'password' => 'correct-password']);

        $this->from(route('login'))->post(route('login.store'), [
            'username' => 'test_user',
            'password' => 'wrong-password',
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['username' => 'The username or password is incorrect.'])
            ->assertSessionHasInput('username', 'test_user')
            ->assertSessionMissing('_old_input.password');

        $this->assertGuest();

        $response = $this->withCookie(config('session.cookie'), session()->getId())
            ->get(route('login'))
            ->assertOk()
            ->assertSeeText('The username or password is incorrect.')
            ->assertSee('value="test_user"', false)
            ->assertDontSee('wrong-password');

        $document = new DOMDocument;
        $previousErrors = libxml_use_internal_errors(true);

        try {
            $document->loadHTML($response->getContent());
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrors);
        }

        $xpath = new DOMXPath($document);
        $this->assertNotNull($xpath->query('//*[@id="login-errors"]')->item(0));
        $this->assertSame(0, $xpath->query('//*[@id="username-error"]')->length);
        $this->assertSame(1, substr_count($document->textContent, 'The username or password is incorrect.'));

        foreach (['username', 'password'] as $field) {
            $input = $xpath->query('//input[@name="'.$field.'"]')->item(0);
            $this->assertNotNull($input);
            $this->assertSame('true', $input->getAttribute('aria-invalid'));
            $this->assertSame('login-errors', $input->getAttribute('aria-describedby'));
        }

        $password = $xpath->query('//input[@name="password"]')->item(0);
        $this->assertSame('password', $password->getAttribute('type'));
        $this->assertSame('', $password->getAttribute('value'));
    }
}
