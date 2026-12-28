<?php

namespace Tests\Feature\Admin;

use App\Models\Direction;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role = 'admin'): User
    {
        return User::factory()->create([
            'role' => $role,
        ]);
    }

    private function createDirection(array $overrides = []): Direction
    {
        return Direction::create(array_merge([
            'name' => 'Restaurants',
            'slug' => 'restaurants',
            'description' => null,
            'sort_order' => 0,
            'is_active' => true,
        ], $overrides));
    }

    private function validProductData(
        int $directionId,
        array $overrides = []
    ): array {
        return array_merge([
            'direction_id' => $directionId,
            'name' => 'Lead Generation',
            'slug' => 'lead-generation',
            'description' => 'Lead generation product',
            'sort_order' => 1,
            'is_active' => '1',
        ], $overrides);
    }

    public function test_guest_cannot_access_products(): void
    {
        $this->get(route('admin.products.index'))
            ->assertRedirect(route('login'));
    }

    public function test_manager_cannot_access_products(): void
    {
        $this->actingAs($this->createUser('manager'));

        $this->get(route('admin.products.index'))
            ->assertForbidden();
    }

    public function test_editor_cannot_access_products(): void
    {
        $this->actingAs($this->createUser('editor'));

        $this->get(route('admin.products.index'))
            ->assertForbidden();
    }

    public function test_admin_can_view_products(): void
    {
        $this->actingAs($this->createUser());

        $direction = $this->createDirection();

        Product::create($this->validProductData($direction->id));

        $this->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('Lead Generation')
            ->assertSee('Restaurants');
    }

    public function test_admin_can_search_products(): void
    {
        $this->actingAs($this->createUser());

        $direction = $this->createDirection();

        Product::create($this->validProductData($direction->id));

        Product::create($this->validProductData($direction->id, [
            'name' => 'Sales Manager',
            'slug' => 'sales-manager',
        ]));

        $this->get(route('admin.products.index', [
            'search' => 'Sales',
        ]))
            ->assertOk()
            ->assertSee('Sales Manager')
            ->assertDontSee('Lead Generation');
    }

    public function test_admin_can_filter_products_by_direction(): void
    {
        $this->actingAs($this->createUser());

        $restaurants = $this->createDirection();

        $dental = $this->createDirection([
            'name' => 'Dental Clinics',
            'slug' => 'dental-clinics',
        ]);

        Product::create($this->validProductData($restaurants->id));

        Product::create($this->validProductData($dental->id, [
            'name' => 'Dental Leads',
            'slug' => 'dental-leads',
        ]));

        $this->get(route('admin.products.index', [
            'direction_id' => $dental->id,
        ]))
            ->assertOk()
            ->assertSee('Dental Leads')
            ->assertDontSee('Lead Generation');
    }

    public function test_admin_can_filter_active_products(): void
    {
        $this->actingAs($this->createUser());

        $direction = $this->createDirection();

        Product::create($this->validProductData($direction->id));

        Product::create($this->validProductData($direction->id, [
            'name' => 'Inactive Product',
            'slug' => 'inactive-product',
            'is_active' => false,
        ]));

        $this->get(route('admin.products.index', [
            'status' => 'active',
        ]))
            ->assertOk()
            ->assertSee('Lead Generation')
            ->assertDontSee('Inactive Product');
    }

    public function test_admin_can_open_create_form(): void
    {
        $this->actingAs($this->createUser());

        $this->createDirection();

        $this->get(route('admin.products.create'))
            ->assertOk()
            ->assertSee('Создание продукта')
            ->assertSee('Restaurants');
    }

    public function test_admin_can_create_product(): void
    {
        $this->actingAs($this->createUser());

        $direction = $this->createDirection();

        $response = $this->post(
            route('admin.products.store'),
            $this->validProductData($direction->id)
        );

        $response->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseHas('products', [
            'direction_id' => $direction->id,
            'name' => 'Lead Generation',
            'slug' => 'lead-generation',
            'is_active' => true,
        ]);
    }

    public function test_admin_cannot_create_product_in_inactive_direction(): void
    {
        $this->actingAs($this->createUser());

        $direction = $this->createDirection([
            'is_active' => false,
        ]);

        $response = $this->post(
            route('admin.products.store'),
            $this->validProductData($direction->id)
        );

        $response->assertSessionHasErrors('direction_id');

        $this->assertDatabaseCount('products', 0);
    }

    public function test_admin_cannot_create_product_with_duplicate_slug_in_same_direction(): void
    {
        $this->actingAs($this->createUser());

        $direction = $this->createDirection();

        Product::create($this->validProductData($direction->id));

        $response = $this->post(
            route('admin.products.store'),
            $this->validProductData($direction->id, [
                'name' => 'Another Lead Generation',
            ])
        );

        $response->assertSessionHasErrors('slug');

        $this->assertDatabaseCount('products', 1);
    }

    public function test_same_slug_is_allowed_in_different_directions(): void
    {
        $this->actingAs($this->createUser());

        $firstDirection = $this->createDirection();

        $secondDirection = $this->createDirection([
            'name' => 'Dental Clinics',
            'slug' => 'dental-clinics',
        ]);

        Product::create($this->validProductData($firstDirection->id));

        $response = $this->post(
            route('admin.products.store'),
            $this->validProductData($secondDirection->id)
        );

        $response->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseCount('products', 2);
    }

    public function test_admin_cannot_create_product_with_invalid_slug(): void
    {
        $this->actingAs($this->createUser());

        $direction = $this->createDirection();

        $response = $this->post(
            route('admin.products.store'),
            $this->validProductData($direction->id, [
                'slug' => 'invalid slug!',
            ])
        );

        $response->assertSessionHasErrors('slug');
    }

    public function test_admin_cannot_create_product_without_name(): void
    {
        $this->actingAs($this->createUser());

        $direction = $this->createDirection();

        $response = $this->post(
            route('admin.products.store'),
            $this->validProductData($direction->id, [
                'name' => '',
            ])
        );

        $response->assertSessionHasErrors('name');
    }

    public function test_admin_can_update_product(): void
    {
        $this->actingAs($this->createUser());

        $direction = $this->createDirection();

        $product = Product::create(
            $this->validProductData($direction->id)
        );

        $response = $this->put(
            route('admin.products.update', $product),
            $this->validProductData($direction->id, [
                'name' => 'Updated Product',
                'slug' => 'updated-product',
            ])
        );

        $response->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Updated Product',
            'slug' => 'updated-product',
        ]);
    }

    public function test_admin_can_move_product_to_another_direction(): void
    {
        $this->actingAs($this->createUser());

        $firstDirection = $this->createDirection();

        $secondDirection = $this->createDirection([
            'name' => 'Dental Clinics',
            'slug' => 'dental-clinics',
        ]);

        $product = Product::create(
            $this->validProductData($firstDirection->id)
        );

        $response = $this->put(
            route('admin.products.update', $product),
            $this->validProductData($secondDirection->id, [
                'name' => 'Dental Lead Generation',
                'slug' => 'dental-lead-generation',
            ])
        );

        $response->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'direction_id' => $secondDirection->id,
            'slug' => 'dental-lead-generation',
        ]);
    }

    public function test_admin_cannot_move_product_to_inactive_direction(): void
    {
        $this->actingAs($this->createUser());

        $firstDirection = $this->createDirection();

        $inactiveDirection = $this->createDirection([
            'name' => 'Inactive Direction',
            'slug' => 'inactive-direction',
            'is_active' => false,
        ]);

        $product = Product::create(
            $this->validProductData($firstDirection->id)
        );

        $response = $this->put(
            route('admin.products.update', $product),
            $this->validProductData($inactiveDirection->id)
        );

        $response->assertSessionHasErrors('direction_id');

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'direction_id' => $firstDirection->id,
        ]);
    }

    public function test_admin_can_deactivate_product_without_deleting_it(): void
    {
        $this->actingAs($this->createUser());

        $direction = $this->createDirection();

        $product = Product::create(
            $this->validProductData($direction->id)
        );

        $response = $this->delete(
            route('admin.products.destroy', $product)
        );

        $response->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'is_active' => false,
        ]);

        $this->assertDatabaseCount('products', 1);
    }

    public function test_manager_cannot_create_product(): void
    {
        $this->actingAs($this->createUser('manager'));

        $direction = $this->createDirection();

        $this->post(
            route('admin.products.store'),
            $this->validProductData($direction->id)
        )->assertForbidden();

        $this->assertDatabaseCount('products', 0);
    }

    public function test_editor_cannot_update_product(): void
    {
        $this->actingAs($this->createUser('editor'));

        $direction = $this->createDirection();

        $product = Product::create(
            $this->validProductData($direction->id)
        );

        $this->put(
            route('admin.products.update', $product),
            $this->validProductData($direction->id, [
                'name' => 'Changed Product',
                'slug' => 'changed-product',
            ])
        )->assertForbidden();

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Lead Generation',
        ]);
    }

    public function test_manager_cannot_deactivate_product(): void
    {
        $this->actingAs($this->createUser('manager'));

        $direction = $this->createDirection();

        $product = Product::create(
            $this->validProductData($direction->id)
        );

        $this->delete(
            route('admin.products.destroy', $product)
        )->assertForbidden();

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'is_active' => true,
        ]);
    }
}