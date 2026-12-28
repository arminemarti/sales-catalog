<?php

namespace Tests\Feature\Admin;

use App\Models\Direction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DirectionManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role = 'admin'): User
    {
        return User::factory()->create([
            'role' => $role,
        ]);
    }

    private function validDirectionData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Restaurants',
            'slug' => 'restaurants',
            'description' => 'Restaurant scripts and proposals',
            'sort_order' => 1,
            'is_active' => '1',
        ], $overrides);
    }

    public function test_guest_cannot_access_directions(): void
    {
        $response = $this->get(route('admin.directions.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_manager_cannot_access_directions(): void
    {
        $this->actingAs($this->createUser('manager'));

        $this->get(route('admin.directions.index'))
            ->assertForbidden();
    }

    public function test_editor_cannot_access_directions(): void
    {
        $this->actingAs($this->createUser('editor'));

        $this->get(route('admin.directions.index'))
            ->assertForbidden();
    }

    public function test_admin_can_view_directions(): void
    {
        $this->actingAs($this->createUser());

        Direction::create($this->validDirectionData());

        $this->get(route('admin.directions.index'))
            ->assertOk()
            ->assertSee('Restaurants')
            ->assertSee('restaurants');
    }

    public function test_admin_can_search_directions(): void
    {
        $this->actingAs($this->createUser());

        Direction::create($this->validDirectionData());

        Direction::create($this->validDirectionData([
            'name' => 'Dental Clinics',
            'slug' => 'dental-clinics',
        ]));

        $this->get(route('admin.directions.index', [
            'search' => 'Dental',
        ]))
            ->assertOk()
            ->assertSee('Dental Clinics')
            ->assertDontSee('Restaurants');
    }

    public function test_admin_can_filter_active_directions(): void
    {
        $this->actingAs($this->createUser());

        Direction::create($this->validDirectionData());

        Direction::create($this->validDirectionData([
            'name' => 'Construction Company',
            'slug' => 'construction-company',
            'is_active' => false,
        ]));

        $this->get(route('admin.directions.index', [
            'status' => 'active',
        ]))
            ->assertOk()
            ->assertSee('Restaurants')
            ->assertDontSee('Construction Company');
    }

    public function test_admin_can_open_create_form(): void
    {
        $this->actingAs($this->createUser());

        $this->get(route('admin.directions.create'))
            ->assertOk()
            ->assertSee('Создание направления');
    }

    public function test_admin_can_create_direction(): void
    {
        $this->actingAs($this->createUser());

        $response = $this->post(
            route('admin.directions.store'),
            $this->validDirectionData()
        );

        $response->assertRedirect(route('admin.directions.index'));

        $this->assertDatabaseHas('directions', [
            'name' => 'Restaurants',
            'slug' => 'restaurants',
            'is_active' => true,
        ]);
    }

    public function test_admin_cannot_create_direction_with_duplicate_slug(): void
    {
        $this->actingAs($this->createUser());

        Direction::create($this->validDirectionData());

        $response = $this->post(
            route('admin.directions.store'),
            $this->validDirectionData([
                'name' => 'Another Restaurant',
            ])
        );

        $response->assertSessionHasErrors('slug');

        $this->assertDatabaseCount('directions', 1);
    }

    public function test_admin_cannot_create_direction_with_invalid_slug(): void
    {
        $this->actingAs($this->createUser());

        $response = $this->post(
            route('admin.directions.store'),
            $this->validDirectionData([
                'slug' => 'Рестораны с пробелами',
            ])
        );

        $response->assertSessionHasErrors('slug');
    }

    public function test_admin_cannot_create_direction_without_name(): void
    {
        $this->actingAs($this->createUser());

        $response = $this->post(
            route('admin.directions.store'),
            $this->validDirectionData([
                'name' => '',
            ])
        );

        $response->assertSessionHasErrors('name');
    }

    public function test_admin_can_update_direction(): void
    {
        $this->actingAs($this->createUser());

        $direction = Direction::create($this->validDirectionData());

        $response = $this->put(
            route('admin.directions.update', $direction),
            $this->validDirectionData([
                'name' => 'Updated Restaurants',
                'slug' => 'updated-restaurants',
            ])
        );

        $response->assertRedirect(route('admin.directions.index'));

        $this->assertDatabaseHas('directions', [
            'id' => $direction->id,
            'name' => 'Updated Restaurants',
            'slug' => 'updated-restaurants',
        ]);
    }

    public function test_admin_can_keep_same_slug_when_updating_direction(): void
    {
        $this->actingAs($this->createUser());

        $direction = Direction::create($this->validDirectionData());

        $response = $this->put(
            route('admin.directions.update', $direction),
            $this->validDirectionData([
                'name' => 'Updated Restaurants',
            ])
        );

        $response->assertRedirect(route('admin.directions.index'));

        $this->assertDatabaseHas('directions', [
            'id' => $direction->id,
            'slug' => 'restaurants',
        ]);
    }

    public function test_admin_can_deactivate_direction_without_deleting_it(): void
    {
        $this->actingAs($this->createUser());

        $direction = Direction::create($this->validDirectionData());

        $response = $this->delete(
            route('admin.directions.destroy', $direction)
        );

        $response->assertRedirect(route('admin.directions.index'));

        $this->assertDatabaseHas('directions', [
            'id' => $direction->id,
            'is_active' => false,
        ]);

        $this->assertDatabaseCount('directions', 1);
    }

    public function test_manager_cannot_create_direction(): void
    {
        $this->actingAs($this->createUser('manager'));

        $this->post(
            route('admin.directions.store'),
            $this->validDirectionData()
        )->assertForbidden();

        $this->assertDatabaseCount('directions', 0);
    }

    public function test_editor_cannot_update_direction(): void
    {
        $this->actingAs($this->createUser('editor'));

        $direction = Direction::create($this->validDirectionData());

        $this->put(
            route('admin.directions.update', $direction),
            $this->validDirectionData([
                'name' => 'Changed',
                'slug' => 'changed',
            ])
        )->assertForbidden();

        $this->assertDatabaseHas('directions', [
            'id' => $direction->id,
            'name' => 'Restaurants',
        ]);
    }

    public function test_manager_cannot_deactivate_direction(): void
    {
        $this->actingAs($this->createUser('manager'));

        $direction = Direction::create($this->validDirectionData());

        $this->delete(
            route('admin.directions.destroy', $direction)
        )->assertForbidden();

        $this->assertDatabaseHas('directions', [
            'id' => $direction->id,
            'is_active' => true,
        ]);
    }
}