<?php

namespace Tests\Feature\Admin;

use App\Models\Region;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegionManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role = 'admin'): User
    {
        return User::factory()->create([
            'role' => $role,
        ]);
    }

    private function validRegionData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Armenia',
            'code' => 'AM',
            'sort_order' => 1,
            'is_active' => '1',
        ], $overrides);
    }

    private function createRegion(array $overrides = []): Region
    {
        return Region::create($this->validRegionData($overrides));
    }

    public function test_guest_cannot_access_regions(): void
    {
        $this->get(route('admin.regions.index'))
            ->assertRedirect(route('login'));
    }

    public function test_manager_cannot_access_regions(): void
    {
        $this->actingAs($this->createUser('manager'));

        $this->get(route('admin.regions.index'))
            ->assertForbidden();
    }

    public function test_editor_cannot_access_regions(): void
    {
        $this->actingAs($this->createUser('editor'));

        $this->get(route('admin.regions.index'))
            ->assertForbidden();
    }

    public function test_admin_can_view_regions(): void
    {
        $this->actingAs($this->createUser());

        $this->createRegion();

        $this->get(route('admin.regions.index'))
            ->assertOk()
            ->assertSee('Armenia')
            ->assertSee('AM');
    }

    public function test_admin_can_search_regions_by_name(): void
    {
        $this->actingAs($this->createUser());

        $this->createRegion();

        $this->createRegion([
            'name' => 'Russia',
            'code' => 'RU',
        ]);

        $this->get(route('admin.regions.index', [
            'search' => 'Armenia',
        ]))
            ->assertOk()
            ->assertSee('Armenia')
            ->assertDontSee('Russia');
    }

    public function test_admin_can_search_regions_by_code(): void
    {
        $this->actingAs($this->createUser());

        $this->createRegion();

        $this->createRegion([
            'name' => 'Russia',
            'code' => 'RU',
        ]);

        $this->get(route('admin.regions.index', [
            'search' => 'RU',
        ]))
            ->assertOk()
            ->assertSee('Russia')
            ->assertDontSee('Armenia');
    }

    public function test_admin_can_filter_active_regions(): void
    {
        $this->actingAs($this->createUser());

        $this->createRegion();

        $this->createRegion([
            'name' => 'Inactive Region',
            'code' => 'IR',
            'is_active' => false,
        ]);

        $this->get(route('admin.regions.index', [
            'status' => 'active',
        ]))
            ->assertOk()
            ->assertSee('Armenia')
            ->assertDontSee('Inactive Region');
    }

    public function test_admin_can_filter_inactive_regions(): void
    {
        $this->actingAs($this->createUser());

        $this->createRegion();

        $this->createRegion([
            'name' => 'Inactive Region',
            'code' => 'IR',
            'is_active' => false,
        ]);

        $this->get(route('admin.regions.index', [
            'status' => 'inactive',
        ]))
            ->assertOk()
            ->assertSee('Inactive Region')
            ->assertDontSee('Armenia');
    }

    public function test_admin_can_open_create_form(): void
    {
        $this->actingAs($this->createUser());

        $this->get(route('admin.regions.create'))
            ->assertOk()
            ->assertSee('Создание региона');
    }

    public function test_admin_can_create_region(): void
    {
        $this->actingAs($this->createUser());

        $response = $this->post(
            route('admin.regions.store'),
            $this->validRegionData()
        );

        $response->assertRedirect(route('admin.regions.index'));

        $this->assertDatabaseHas('regions', [
            'name' => 'Armenia',
            'code' => 'AM',
            'is_active' => true,
        ]);
    }

    public function test_region_code_is_converted_to_uppercase(): void
    {
        $this->actingAs($this->createUser());

        $response = $this->post(
            route('admin.regions.store'),
            $this->validRegionData([
                'code' => 'am',
            ])
        );

        $response->assertRedirect(route('admin.regions.index'));

        $this->assertDatabaseHas('regions', [
            'name' => 'Armenia',
            'code' => 'AM',
        ]);
    }

    public function test_admin_cannot_create_region_with_duplicate_code(): void
    {
        $this->actingAs($this->createUser());

        $this->createRegion();

        $response = $this->post(
            route('admin.regions.store'),
            $this->validRegionData([
                'name' => 'Another Armenia',
                'code' => 'AM',
            ])
        );

        $response->assertSessionHasErrors('code');

        $this->assertDatabaseCount('regions', 1);
    }

    public function test_admin_cannot_create_region_with_invalid_code(): void
    {
        $this->actingAs($this->createUser());

        $response = $this->post(
            route('admin.regions.store'),
            $this->validRegionData([
                'code' => 'invalid code!',
            ])
        );

        $response->assertSessionHasErrors('code');

        $this->assertDatabaseCount('regions', 0);
    }

    public function test_admin_cannot_create_region_without_name(): void
    {
        $this->actingAs($this->createUser());

        $response = $this->post(
            route('admin.regions.store'),
            $this->validRegionData([
                'name' => '',
            ])
        );

        $response->assertSessionHasErrors('name');

        $this->assertDatabaseCount('regions', 0);
    }

    public function test_admin_can_update_region(): void
    {
        $this->actingAs($this->createUser());

        $region = $this->createRegion();

        $response = $this->put(
            route('admin.regions.update', $region),
            $this->validRegionData([
                'name' => 'Updated Armenia',
                'code' => 'AM2',
            ])
        );

        $response->assertRedirect(route('admin.regions.index'));

        $this->assertDatabaseHas('regions', [
            'id' => $region->id,
            'name' => 'Updated Armenia',
            'code' => 'AM2',
        ]);
    }

    public function test_admin_can_keep_own_region_code_when_updating(): void
    {
        $this->actingAs($this->createUser());

        $region = $this->createRegion();

        $response = $this->put(
            route('admin.regions.update', $region),
            $this->validRegionData([
                'name' => 'Updated Armenia',
            ])
        );

        $response->assertRedirect(route('admin.regions.index'));

        $this->assertDatabaseHas('regions', [
            'id' => $region->id,
            'code' => 'AM',
        ]);
    }

    public function test_admin_cannot_change_region_code_to_existing_code(): void
    {
        $this->actingAs($this->createUser());

        $this->createRegion();

        $secondRegion = $this->createRegion([
            'name' => 'Russia',
            'code' => 'RU',
        ]);

        $response = $this->put(
            route('admin.regions.update', $secondRegion),
            $this->validRegionData([
                'name' => 'Russia',
                'code' => 'AM',
            ])
        );

        $response->assertSessionHasErrors('code');

        $this->assertDatabaseHas('regions', [
            'id' => $secondRegion->id,
            'code' => 'RU',
        ]);
    }

    public function test_admin_can_deactivate_region_without_deleting_it(): void
    {
        $this->actingAs($this->createUser());

        $region = $this->createRegion();

        $response = $this->delete(
            route('admin.regions.destroy', $region)
        );

        $response->assertRedirect(route('admin.regions.index'));

        $this->assertDatabaseHas('regions', [
            'id' => $region->id,
            'is_active' => false,
        ]);

        $this->assertDatabaseCount('regions', 1);
    }

    public function test_manager_cannot_create_region(): void
    {
        $this->actingAs($this->createUser('manager'));

        $this->post(
            route('admin.regions.store'),
            $this->validRegionData()
        )->assertForbidden();

        $this->assertDatabaseCount('regions', 0);
    }

    public function test_editor_cannot_update_region(): void
    {
        $this->actingAs($this->createUser('editor'));

        $region = $this->createRegion();

        $this->put(
            route('admin.regions.update', $region),
            $this->validRegionData([
                'name' => 'Changed Region',
                'code' => 'CR',
            ])
        )->assertForbidden();

        $this->assertDatabaseHas('regions', [
            'id' => $region->id,
            'name' => 'Armenia',
            'code' => 'AM',
        ]);
    }

    public function test_manager_cannot_deactivate_region(): void
    {
        $this->actingAs($this->createUser('manager'));

        $region = $this->createRegion();

        $this->delete(
            route('admin.regions.destroy', $region)
        )->assertForbidden();

        $this->assertDatabaseHas('regions', [
            'id' => $region->id,
            'is_active' => true,
        ]);
    }
}
