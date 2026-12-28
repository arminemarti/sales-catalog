<?php

namespace Tests\Feature;

use App\Models\Direction;
use App\Models\Language;
use App\Models\Material;
use App\Models\MaterialRevision;
use App\Models\MaterialVariant;
use App\Models\Product;
use App\Models\Region;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MaterialCatalogTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role = 'manager'): User
    {
        return User::factory()->create([
            'role' => $role,
        ]);
    }

    private function createDirection(string $name = 'Restaurants'): Direction
    {
        static $number = 0;
        $number++;

        return Direction::create([
            'name' => $name,
            'slug' => 'direction-' . $number,
            'description' => null,
            'sort_order' => $number,
            'is_active' => true,
        ]);
    }

    private function createRegion(
        string $name = 'Armenia',
        string $code = 'AM'
    ): Region {
        static $number = 0;
        $number++;

        return Region::create([
            'name' => $name,
            'code' => $code . $number,
            'sort_order' => $number,
            'is_active' => true,
        ]);
    }

    private function createLanguage(
        string $name = 'English',
        string $code = 'EN'
    ): Language {
        static $number = 0;
        $number++;

        return Language::create([
            'name' => $name,
            'code' => $code . $number,
            'sort_order' => $number,
            'is_active' => true,
        ]);
    }

    private function createMaterial(
        User $user,
        string $title,
        string $status = 'published',
        array $options = []
    ): Material {
        $direction = $options['direction'] ?? $this->createDirection();

        $material = Material::create([
            'direction_id' => $direction->id,
            'product_id' => $options['product_id'] ?? null,
            'type' => $options['type'] ?? Material::TYPE_SCRIPT,
            'created_by' => $user->id,
        ]);

        $region = $options['region'] ?? $this->createRegion();
        $language = $options['language'] ?? $this->createLanguage();

        $variant = MaterialVariant::create([
            'material_id' => $material->id,
            'region_id' => $region->id,
            'language_id' => $language->id,
        ]);

        $revision = MaterialRevision::create([
            'material_variant_id' => $variant->id,
            'version' => 1,
            'status' => $status,
            'title' => $title,
            'description' => 'Test description',
            'created_by' => $user->id,
            'saved_at' => now(),
            'published_at' => $status === 'published' ? now() : null,
        ]);

        if ($status === 'published') {
            $variant->update([
                'published_revision_id' => $revision->id,
            ]);
        }

        return $material;
    }

    public function test_guest_cannot_access_catalog(): void
    {
        $this->get(route('catalog.index'))
            ->assertRedirect(route('login'));
    }

    public function test_manager_can_view_published_material(): void
    {
        $user = $this->createUser();

        $this->createMaterial($user, 'Published script');

        $this->actingAs($user)
            ->get(route('catalog.index'))
            ->assertOk()
            ->assertSee('Published script');
    }

    public function test_manager_cannot_view_draft_in_catalog(): void
    {
        $user = $this->createUser();

        $this->createMaterial($user, 'Draft script', 'draft');

        $this->actingAs($user)
            ->get(route('catalog.index'))
            ->assertOk()
            ->assertDontSee('Draft script');
    }

    public function test_editor_can_view_draft_in_catalog(): void
    {
        $user = $this->createUser('editor');

        $this->createMaterial($user, 'Editor draft', 'draft');

        $this->actingAs($user)
            ->get(route('catalog.index'))
            ->assertOk()
            ->assertSee('Editor draft');
    }

    public function test_admin_can_view_draft_in_catalog(): void
    {
        $user = $this->createUser('admin');

        $this->createMaterial($user, 'Admin draft', 'draft');

        $this->actingAs($user)
            ->get(route('catalog.index'))
            ->assertOk()
            ->assertSee('Admin draft');
    }

    public function test_catalog_can_search_by_title(): void
    {
        $user = $this->createUser();

        $this->createMaterial($user, 'Dental clinic welcome');
        $this->createMaterial($user, 'Restaurant sales script');

        $this->actingAs($user)
            ->get(route('catalog.index', ['q' => 'Dental']))
            ->assertOk()
            ->assertSee('Dental clinic welcome')
            ->assertDontSee('Restaurant sales script');
    }

    public function test_manager_searches_only_published_titles(): void
    {
        $user = $this->createUser();

        $this->createMaterial($user, 'Public welcome');
        $this->createMaterial($user, 'Private draft', 'draft');

        $this->actingAs($user)
            ->get(route('catalog.index', ['q' => 'Private']))
            ->assertOk()
            ->assertDontSee('Private draft');
    }

    public function test_catalog_can_filter_by_direction(): void
    {
        $user = $this->createUser();

        $restaurants = $this->createDirection('Restaurants');
        $dental = $this->createDirection('Dental');

        $this->createMaterial($user, 'Restaurant script', 'published', [
            'direction' => $restaurants,
        ]);

        $this->createMaterial($user, 'Dental script', 'published', [
            'direction' => $dental,
        ]);

        $this->actingAs($user)
            ->get(route('catalog.index', [
                'direction_id' => $restaurants->id,
            ]))
            ->assertOk()
            ->assertSee('Restaurant script')
            ->assertDontSee('Dental script');
    }

    public function test_catalog_can_filter_by_type(): void
    {
        $user = $this->createUser();

        $this->createMaterial($user, 'Script material', 'published', [
            'type' => Material::TYPE_SCRIPT,
        ]);

        $this->createMaterial($user, 'Proposal material', 'published', [
            'type' => Material::TYPE_PROPOSAL,
        ]);

        $this->actingAs($user)
            ->get(route('catalog.index', ['type' => 'script']))
            ->assertOk()
            ->assertSee('Script material')
            ->assertDontSee('Proposal material');
    }

    public function test_manager_does_not_get_other_region_variant(): void
    {
        $user = $this->createUser();

        $material = $this->createMaterial($user, 'Regional material');

        $otherRegion = $this->createRegion('Georgia', 'GE');

        $otherLanguage = $this->createLanguage('Russian', 'RU');

        $this->actingAs($user)
            ->get(route('catalog.index', [
                'region_id' => $otherRegion->id,
                'language_id' => $otherLanguage->id,
            ]))
            ->assertOk()
            ->assertDontSee('Regional material');
    }

    public function test_catalog_show_page_is_available_to_manager_for_published_material(): void
    {
        $user = $this->createUser();

        $material = $this->createMaterial($user, 'Published material');

        $this->actingAs($user)
            ->get(route('catalog.show', $material))
            ->assertOk()
            ->assertSee('Published material');
    }

    public function test_manager_cannot_open_material_without_published_variant(): void
    {
        $user = $this->createUser();

        $material = $this->createMaterial($user, 'Draft material', 'draft');

        $this->actingAs($user)
            ->get(route('catalog.show', $material))
            ->assertForbidden();
    }
}
