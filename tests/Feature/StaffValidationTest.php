<?php

namespace Tests\Feature;

use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StaffValidationTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('validPersonalDetails')]
    public function test_staff_can_be_created_with_reference_valid_names_and_usernames(string $fullName, string $username): void
    {
        $this->actingAs(User::factory()->create());

        $this->post(route('staff.store'), $this->staffData([
            'full_name' => $fullName,
            'username' => $username,
        ]))->assertRedirect(route('staff.index'))->assertSessionHasNoErrors();

        $created = User::query()->where('username', $username)->firstOrFail();
        $this->assertSame($fullName, $created->full_name);
        $this->assertSame(User::ROLE_USER, $created->role);
        $this->assertTrue(Hash::check('test-password', $created->password));
    }

    public static function validPersonalDetails(): array
    {
        return [
            'unicode names and username characters' => ['Élodie 李', 'élodie_李-٢'],
            'minimum unicode character lengths' => ['李雷', '王٢'],
            'maximum lengths' => [str_repeat('A', 100), str_repeat('u', 50)],
        ];
    }

    #[DataProvider('invalidPersonalDetails')]
    public function test_staff_rejects_invalid_names_and_usernames(string $field, mixed $value): void
    {
        $this->actingAs(User::factory()->create());

        $this->from(route('staff.create'))
            ->post(route('staff.store'), $this->staffData([$field => $value]))
            ->assertRedirect(route('staff.create'))
            ->assertSessionHasErrors($field);

        $this->assertDatabaseCount('users', 1);
    }

    public static function invalidPersonalDetails(): array
    {
        return [
            'missing full name' => ['full_name', ''],
            'full name must be a string' => ['full_name', ['Avery']],
            'full name contains digits' => ['full_name', 'Avery Staff2'],
            'full name contains punctuation' => ['full_name', 'Avery-Staff'],
            'full name contains repeated spaces' => ['full_name', 'Avery  Staff'],
            'full name too short' => ['full_name', 'A'],
            'full name too long' => ['full_name', str_repeat('A', 101)],
            'missing username' => ['username', ''],
            'username must be a string' => ['username', ['avery']],
            'username contains spaces' => ['username', 'avery staff'],
            'username contains punctuation' => ['username', 'avery.staff'],
            'username too short' => ['username', 'a'],
            'username too long' => ['username', str_repeat('u', 51)],
        ];
    }

    public function test_staff_creation_rejects_a_duplicate_username(): void
    {
        $this->actingAs(User::factory()->create(['username' => 'taken_user']));

        $this->from(route('staff.create'))
            ->post(route('staff.store'), $this->staffData(['username' => 'taken_user']))
            ->assertRedirect(route('staff.create'))
            ->assertSessionHasErrors('username');

        $this->assertDatabaseCount('users', 1);
    }

    public function test_staff_update_allows_the_same_username_and_preserves_admin_role_and_password(): void
    {
        $staff = User::factory()->create([
            'username' => 'same_user',
            'full_name' => 'Current Staff',
            'role' => User::ROLE_ADMIN,
        ]);
        $originalPassword = $staff->password;

        $this->actingAs($staff)
            ->put(route('staff.update', $staff), $this->staffData([
                'username' => 'same_user',
                'full_name' => 'Updated Staff',
                'role' => User::ROLE_ADMIN,
                'password' => null,
                'password_confirmation' => null,
            ]))->assertRedirect(route('staff.index'))->assertSessionHasNoErrors();

        $this->assertSame('Updated Staff', $staff->fresh()->full_name);
        $this->assertSame(User::ROLE_ADMIN, $staff->fresh()->role);
        $this->assertSame($originalPassword, $staff->fresh()->password);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_staff_update_rejects_another_users_username(): void
    {
        $operator = User::factory()->create(['username' => 'taken_user']);
        $staff = User::factory()->create(['username' => 'existing_user', 'full_name' => 'Current Staff']);

        $this->actingAs($operator)
            ->from(route('staff.edit', $staff))
            ->put(route('staff.update', $staff), $this->staffData(['username' => 'taken_user']))
            ->assertRedirect(route('staff.edit', $staff))
            ->assertSessionHasErrors('username');

        $this->assertSame('existing_user', $staff->fresh()->username);
        $this->assertSame('Current Staff', $staff->fresh()->full_name);
    }

    #[DataProvider('creatableRoles')]
    public function test_staff_creation_accepts_user_or_admin_roles(string $role): void
    {
        $this->actingAs(User::factory()->create());

        $this->post(route('staff.store'), $this->staffData(['role' => $role]))
            ->assertRedirect(route('staff.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['username' => 'new_staff', 'role' => $role]);
        $this->assertDatabaseCount('users', 2);
    }

    public static function creatableRoles(): array
    {
        return [
            'user' => [User::ROLE_USER],
            'admin' => [User::ROLE_ADMIN],
        ];
    }

    public function test_staff_creation_rejects_an_unknown_role(): void
    {
        $this->actingAs(User::factory()->create());

        $this->from(route('staff.create'))
            ->post(route('staff.store'), $this->staffData(['role' => 'Owner']))
            ->assertRedirect(route('staff.create'))
            ->assertSessionHasErrors('role');

        $this->assertDatabaseCount('users', 1);
    }

    #[DataProvider('tamperedRoles')]
    public function test_staff_update_rejects_a_changed_role(string $existingRole, string $submittedRole): void
    {
        $staff = User::factory()->create(['full_name' => 'Current Staff', 'role' => $existingRole]);

        $this->actingAs($staff)
            ->from(route('staff.edit', $staff))
            ->put(route('staff.update', $staff), $this->staffData(['role' => $submittedRole]))
            ->assertRedirect(route('staff.edit', $staff))
            ->assertSessionHasErrors('role');

        $this->assertSame($existingRole, $staff->fresh()->role);
        $this->assertSame('Current Staff', $staff->fresh()->full_name);
    }

    public static function tamperedRoles(): array
    {
        return [
            'user cannot become admin' => [User::ROLE_USER, User::ROLE_ADMIN],
            'admin cannot become user' => [User::ROLE_ADMIN, User::ROLE_USER],
        ];
    }

    public function test_staff_creation_lets_the_role_be_selected_and_preserves_the_old_selection(): void
    {
        $this->actingAs(User::factory()->create());

        $response = $this->withSession(['_old_input' => ['role' => User::ROLE_ADMIN]])
            ->get(route('staff.create'))->assertOk()->assertSee('novalidate', false);
        $xpath = $this->formXPath($response->getContent());
        $select = $xpath->query('//select[@name="role"]')->item(0);

        $this->assertNotNull($select);
        $this->assertFalse($select->hasAttribute('disabled'));
        $options = [];

        foreach ($xpath->query('./option', $select) as $option) {
            $options[] = $option->getAttribute('value');
        }

        $this->assertSame([User::ROLE_USER, User::ROLE_ADMIN], $options);
        $selected = $xpath->query('./option[@selected]', $select)->item(0);
        $this->assertNotNull($selected);
        $this->assertSame(User::ROLE_ADMIN, $selected->getAttribute('value'));
    }

    public function test_staff_edit_role_is_readonly_and_ignores_tampered_old_input(): void
    {
        $staff = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $response = $this->actingAs($staff)
            ->withSession(['_old_input' => ['role' => User::ROLE_USER]])
            ->get(route('staff.edit', $staff))->assertOk()->assertSee('novalidate', false);
        $xpath = $this->formXPath($response->getContent());
        $input = $xpath->query('//input[@name="role"]')->item(0);

        $this->assertNotNull($input);
        $this->assertTrue($input->hasAttribute('readonly'));
        $this->assertSame(User::ROLE_ADMIN, $input->getAttribute('value'));
        $this->assertSame(0, $xpath->query('//select[@name="role"]')->length);
        $submit = $xpath->query('//form[@action="'.route('staff.update', $staff).'"]//button[@type="submit"]')->item(0);
        $this->assertNotNull($submit);
        $this->assertSame('Save changes', trim($submit->textContent));
    }

    public function test_staff_creation_keeps_avatar_help_with_its_upload_control_and_uses_add_user_label(): void
    {
        $response = $this->actingAs(User::factory()->create())
            ->get(route('staff.create'))->assertOk();
        $xpath = $this->formXPath($response->getContent());
        $field = $xpath->query('//label[@for="profile"]/parent::*')->item(0);
        $this->assertNotNull($field);
        $children = $xpath->query('./*', $field);
        $this->assertSame(2, $children->length);
        $this->assertSame('label', $children->item(0)->nodeName);
        $wrapper = $children->item(1);
        $this->assertSame('div', $wrapper->nodeName);
        $upload = $xpath->query('./input[@id="profile"]', $wrapper)->item(0);
        $this->assertNotNull($upload);
        $this->assertStringContainsString('profile-help', $upload->getAttribute('aria-describedby'));
        $help = $xpath->query('./input[@id="profile"]/following-sibling::*[1]', $wrapper)->item(0);
        $this->assertNotNull($help);
        $this->assertSame('profile-help', $help->getAttribute('id'));
        $this->assertSame('JPEG or PNG. Maximum size: 2 MB.', trim($help->textContent));
        $this->assertNotNull($xpath->query('./img[@id="staff-profile-preview"]', $wrapper)->item(0));
        $submit = $xpath->query('//form[@action="'.route('staff.store').'"]//button[@type="submit"]')->item(0);
        $this->assertNotNull($submit);
        $this->assertSame('Add user', trim($submit->textContent));
    }

    public function test_staff_profile_accepts_a_png_at_the_two_megabyte_limit(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());

        $this->post(route('staff.store'), $this->staffData(['profile' => $this->pngFile('avatar.png')->size(2048)]))
            ->assertRedirect(route('staff.index'))->assertSessionHasNoErrors();

        $created = User::query()->where('username', 'new_staff')->firstOrFail();
        Storage::disk('public')->assertExists($created->profile);
    }

    #[DataProvider('invalidProfiles')]
    public function test_staff_profile_rejects_disallowed_content_and_extensions(string $filename, string $contents, string $mimeType): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());

        $this->from(route('staff.create'))
            ->post(route('staff.store'), $this->staffData([
                'profile' => UploadedFile::fake()->createWithContent($filename, $contents)->mimeType($mimeType),
            ]))
            ->assertRedirect(route('staff.create'))
            ->assertSessionHasErrors('profile');

        $this->assertDatabaseCount('users', 1);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public static function invalidProfiles(): array
    {
        return [
            'non-image content with image extension' => ['avatar.jpg', 'This is not an image.', 'text/plain'],
            'png content with disallowed extension' => ['avatar.txt', self::pngContents(), 'image/png'],
            'webp content with allowed extension' => ['avatar.png', base64_decode('UklGRiIAAABXRUJQVlA4IBYAAAAwAQCdASoBAAEADsD+JaQAA3AAAAAA'), 'image/webp'],
        ];
    }

    public function test_staff_profile_rejects_images_larger_than_two_megabytes(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());

        $this->from(route('staff.create'))
            ->post(route('staff.store'), $this->staffData(['profile' => $this->pngFile('avatar.png')->size(2049)]))
            ->assertRedirect(route('staff.create'))
            ->assertSessionHasErrors('profile');

        $this->assertDatabaseCount('users', 1);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    private function formXPath(string $html): DOMXPath
    {
        $document = new DOMDocument;
        $previousErrors = libxml_use_internal_errors(true);

        try {
            $document->loadHTML($html);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrors);
        }

        return new DOMXPath($document);
    }

    private function staffData(array $overrides = []): array
    {
        return array_replace([
            'full_name' => 'Avery Staff',
            'username' => 'new_staff',
            'password' => 'test-password',
            'password_confirmation' => 'test-password',
            'role' => User::ROLE_USER,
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
