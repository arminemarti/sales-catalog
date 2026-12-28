<?php

namespace Tests\Feature\Admin;

use App\Models\Language;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LanguageManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role = 'admin'): User
    {
        return User::factory()->create([
            'role' => $role,
        ]);
    }

    private function validLanguageData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Armenian',
            'code' => 'HY',
            'sort_order' => 1,
            'is_active' => '1',
        ], $overrides);
    }

    private function createLanguage(array $overrides = []): Language
    {
        return Language::create(array_merge([
            'name' => 'Armenian',
            'code' => 'HY',
            'sort_order' => 1,
            'is_active' => true,
        ], $overrides));
    }

    // Access

    public function test_guest_cannot_access_languages(): void
    {
        $response = $this->get(route('admin.languages.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_manager_cannot_access_languages(): void
    {
        $this->actingAs($this->createUser('manager'));

        $this->get(route('admin.languages.index'))
            ->assertForbidden();
    }

    public function test_editor_cannot_access_languages(): void
    {
        $this->actingAs($this->createUser('editor'));

        $this->get(route('admin.languages.index'))
            ->assertForbidden();
    }

    public function test_admin_can_view_languages(): void
    {
        $this->actingAs($this->createUser());

        $this->createLanguage();

        $this->get(route('admin.languages.index'))
            ->assertOk()
            ->assertSee('Armenian')
            ->assertSee('HY');
    }

    // Search

    public function test_admin_can_search_languages_by_name(): void
    {
        $this->actingAs($this->createUser());

        $this->createLanguage([
            'name' => 'Armenian',
            'code' => 'HY',
        ]);

        $this->createLanguage([
            'name' => 'Russian',
            'code' => 'RU',
        ]);

        $this->get(route('admin.languages.index', [
            'search' => 'Armenian',
        ]))
            ->assertOk()
            ->assertSee('Armenian')
            ->assertDontSee('Russian');
    }

    public function test_admin_can_search_languages_by_code(): void
    {
        $this->actingAs($this->createUser());

        $this->createLanguage([
            'name' => 'Armenian',
            'code' => 'HY',
        ]);

        $this->createLanguage([
            'name' => 'Russian',
            'code' => 'RU',
        ]);

        $this->get(route('admin.languages.index', [
            'search' => 'RU',
        ]))
            ->assertOk()
            ->assertSee('Russian')
            ->assertDontSee('Armenian');
    }

    // Filters

    public function test_admin_can_filter_active_languages(): void
    {
        $this->actingAs($this->createUser());

        $this->createLanguage([
            'name' => 'Armenian',
            'code' => 'HY',
            'is_active' => true,
        ]);

        $this->createLanguage([
            'name' => 'Russian',
            'code' => 'RU',
            'is_active' => false,
        ]);

        $this->get(route('admin.languages.index', [
            'status' => 'active',
        ]))
            ->assertOk()
            ->assertSee('Armenian')
            ->assertDontSee('Russian');
    }

    public function test_admin_can_filter_inactive_languages(): void
    {
        $this->actingAs($this->createUser());

        $this->createLanguage([
            'name' => 'Armenian',
            'code' => 'HY',
            'is_active' => true,
        ]);

        $this->createLanguage([
            'name' => 'Russian',
            'code' => 'RU',
            'is_active' => false,
        ]);

        $this->get(route('admin.languages.index', [
            'status' => 'inactive',
        ]))
            ->assertOk()
            ->assertSee('Russian')
            ->assertDontSee('Armenian');
    }

    // Create

    public function test_admin_can_open_create_form(): void
    {
        $this->actingAs($this->createUser());

        $this->get(route('admin.languages.create'))
            ->assertOk()
            ->assertSee('Добавление языка');
    }

    public function test_admin_can_create_language(): void
    {
        $this->actingAs($this->createUser());

        $response = $this->post(
            route('admin.languages.store'),
            $this->validLanguageData()
        );

        $response->assertRedirect(route('admin.languages.index'));

        $this->assertDatabaseHas('languages', [
            'name' => 'Armenian',
            'code' => 'HY',
            'sort_order' => 1,
            'is_active' => true,
        ]);
    }

    public function test_language_code_is_converted_to_uppercase(): void
    {
        $this->actingAs($this->createUser());

        $this->post(
            route('admin.languages.store'),
            $this->validLanguageData([
                'code' => 'ru',
                'name' => 'Russian',
            ])
        )
            ->assertRedirect(route('admin.languages.index'));

        $this->assertDatabaseHas('languages', [
            'name' => 'Russian',
            'code' => 'RU',
        ]);
    }

    public function test_admin_cannot_create_language_with_duplicate_code(): void
    {
        $this->actingAs($this->createUser());

        $this->createLanguage([
            'code' => 'HY',
        ]);

        $this->post(
            route('admin.languages.store'),
            $this->validLanguageData([
                'name' => 'Another Armenian',
                'code' => 'HY',
            ])
        )
            ->assertSessionHasErrors('code');
    }

    public function test_admin_cannot_create_language_with_invalid_code(): void
    {
        $this->actingAs($this->createUser());

        $this->post(
            route('admin.languages.store'),
            $this->validLanguageData([
                'code' => 'HY!',
            ])
        )
            ->assertSessionHasErrors('code');
    }

    public function test_admin_cannot_create_language_without_name(): void
    {
        $this->actingAs($this->createUser());

        $this->post(
            route('admin.languages.store'),
            $this->validLanguageData([
                'name' => '',
            ])
        )
            ->assertSessionHasErrors('name');
    }

    // Update

    public function test_admin_can_update_language(): void
    {
        $this->actingAs($this->createUser());

        $language = $this->createLanguage();

        $response = $this->put(
            route('admin.languages.update', $language),
            $this->validLanguageData([
                'name' => 'Armenian Language',
                'code' => 'HY',
                'sort_order' => 5,
            ])
        );

        $response->assertRedirect(route('admin.languages.index'));

        $this->assertDatabaseHas('languages', [
            'id' => $language->id,
            'name' => 'Armenian Language',
            'code' => 'HY',
            'sort_order' => 5,
        ]);
    }

    public function test_admin_can_keep_own_language_code_when_updating(): void
    {
        $this->actingAs($this->createUser());

        $language = $this->createLanguage([
            'code' => 'HY',
        ]);

        $this->put(
            route('admin.languages.update', $language),
            $this->validLanguageData([
                'name' => 'Armenian Updated',
                'code' => 'HY',
            ])
        )
            ->assertRedirect(route('admin.languages.index'))
            ->assertSessionHasNoErrors();
    }

    public function test_admin_cannot_change_language_code_to_existing_code(): void
    {
        $this->actingAs($this->createUser());

        $this->createLanguage([
            'name' => 'Armenian',
            'code' => 'HY',
        ]);

        $language = $this->createLanguage([
            'name' => 'Russian',
            'code' => 'RU',
        ]);

        $this->put(
            route('admin.languages.update', $language),
            $this->validLanguageData([
                'name' => 'Russian',
                'code' => 'HY',
            ])
        )
            ->assertSessionHasErrors('code');
    }

    // Deactivate

    public function test_admin_can_deactivate_language_without_deleting_it(): void
    {
        $this->actingAs($this->createUser());

        $language = $this->createLanguage();

        $this->delete(
            route('admin.languages.destroy', $language)
        )
            ->assertRedirect(route('admin.languages.index'));

        $this->assertDatabaseHas('languages', [
            'id' => $language->id,
            'is_active' => false,
        ]);

        $this->assertDatabaseCount('languages', 1);
    }

    // Role restrictions

    public function test_manager_cannot_create_language(): void
    {
        $this->actingAs($this->createUser('manager'));

        $this->post(
            route('admin.languages.store'),
            $this->validLanguageData()
        )
            ->assertForbidden();
    }

    public function test_editor_cannot_update_language(): void
    {
        $this->actingAs($this->createUser('editor'));

        $language = $this->createLanguage();

        $this->put(
            route('admin.languages.update', $language),
            $this->validLanguageData([
                'name' => 'Changed',
            ])
        )
            ->assertForbidden();
    }

    public function test_manager_cannot_deactivate_language(): void
    {
        $this->actingAs($this->createUser('manager'));

        $language = $this->createLanguage();

        $this->delete(
            route('admin.languages.destroy', $language)
        )
            ->assertForbidden();

        $this->assertDatabaseHas('languages', [
            'id' => $language->id,
            'is_active' => true,
        ]);
    }
}
