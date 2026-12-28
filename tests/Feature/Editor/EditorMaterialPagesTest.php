<?php

namespace Tests\Feature\Editor;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class EditorMaterialPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('private');
    }

    /**
     * Создание пользователя с указанной ролью.
     */
    private function createUser(string $role = 'editor'): User
    {
        $user = User::factory()->create();

        DB::table('users')
            ->where('id', $user->id)
            ->update(['role' => $role]);

        return $user->fresh();
    }

    /**
     * Создание материала, варианта и первой редакции.
     *
     * Для published автоматически создаётся содержимое,
     * чтобы материал был корректно опубликован.
     */
    private function createFixture(
        string $type = 'script',
        string $status = 'draft',
        ?User $creator = null,
        string $title = 'Editor test material'
    ): array {
        $creator ??= $this->createUser('editor');

        $now = now();
        $suffix = strtolower(Str::random(8));

        $directionId = DB::table('directions')->insertGetId([
            'name' => 'Direction ' . $suffix,
            'slug' => 'direction-' . $suffix,
            'sort_order' => 0,
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $materialId = DB::table('materials')->insertGetId([
            'direction_id' => $directionId,
            'product_id' => null,
            'type' => $type,
            'created_by' => $creator->id,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $regionId = DB::table('regions')->insertGetId([
            'name' => 'Region ' . $suffix,
            'code' => strtoupper(substr($suffix, 0, 8)),
            'sort_order' => 0,
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $languageId = DB::table('languages')->insertGetId([
            'name' => 'Language ' . $suffix,
            'code' => strtoupper(substr($suffix, 0, 8)),
            'sort_order' => 0,
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $variantId = DB::table('material_variants')->insertGetId([
            'material_id' => $materialId,
            'region_id' => $regionId,
            'language_id' => $languageId,
            'published_revision_id' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $revisionId = DB::table('material_revisions')->insertGetId([
            'material_variant_id' => $variantId,
            'version' => 1,
            'status' => $status,
            'title' => $title,
            'description' => 'Test description',
            'created_by' => $creator->id,
            'saved_at' => $now,
            'published_at' => $status === 'published' ? $now : null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        if ($status === 'published') {
            DB::table('material_variants')
                ->where('id', $variantId)
                ->update([
                    'published_revision_id' => $revisionId,
                ]);
        }

        if ($type === 'script') {
            DB::table('scripts')->insert([
                'revision_id' => $revisionId,
                'content' => 'Test script content',
                'stage' => 'First contact',
                'channel' => 'Phone',
                'internal_notes' => 'Internal test notes',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        if ($type === 'proposal') {
            $path = 'proposals/' . $revisionId . '/test.pdf';

            Storage::disk('private')->put(
                $path,
                "%PDF-1.4\nTest PDF content\n%%EOF"
            );

            DB::table('proposals')->insert([
                'revision_id' => $revisionId,
                'original_filename' => 'test.pdf',
                'file_path' => $path,
                'mime_type' => 'application/pdf',
                'file_size' => 35,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        return [
            'creator' => $creator,
            'direction_id' => $directionId,
            'material_id' => $materialId,
            'region_id' => $regionId,
            'language_id' => $languageId,
            'variant_id' => $variantId,
            'revision_id' => $revisionId,
        ];
    }

    /**
     * Создание опубликованной редакции и следующего черновика.
     */
    private function createPublishedAndDraftFixture(
        string $type = 'script'
    ): array {
        $fixture = $this->createFixture(
            $type,
            'published',
            null,
            'Published material'
        );

        $now = now();

        $draftId = DB::table('material_revisions')->insertGetId([
            'material_variant_id' => $fixture['variant_id'],
            'version' => 2,
            'status' => 'draft',
            'title' => 'Draft revision',
            'description' => 'Draft description',
            'created_by' => $fixture['creator']->id,
            'saved_at' => $now,
            'published_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        if ($type === 'script') {
            DB::table('scripts')->insert([
                'revision_id' => $draftId,
                'content' => 'Draft script content',
                'stage' => 'Negotiation',
                'channel' => 'Email',
                'internal_notes' => 'Draft internal notes',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        return array_merge($fixture, [
            'draft_id' => $draftId,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Materials index
    |--------------------------------------------------------------------------
    */

    public function test_guest_cannot_open_editor_materials_index(): void
    {
        $this->get(route('editor.materials.index'))
            ->assertRedirect(route('login'));
    }

    public function test_manager_cannot_open_editor_materials_index(): void
    {
        $manager = $this->createUser('manager');

        $this->actingAs($manager)
            ->get(route('editor.materials.index'))
            ->assertForbidden();
    }

    public function test_editor_can_open_materials_index(): void
    {
        $editor = $this->createUser('editor');

        $this->createFixture(
            'script',
            'draft',
            $editor,
            'Index test script'
        );

        $this->actingAs($editor)
            ->get(route('editor.materials.index'))
            ->assertOk()
            ->assertSee('Index test script');
    }

    public function test_admin_can_open_materials_index(): void
    {
        $admin = $this->createUser('admin');

        $this->actingAs($admin)
            ->get(route('editor.materials.index'))
            ->assertOk();
    }

    public function test_editor_can_search_materials_by_title(): void
    {
        $editor = $this->createUser('editor');

        $this->createFixture(
            'script',
            'draft',
            $editor,
            'Dental welcome script'
        );

        $this->createFixture(
            'script',
            'draft',
            $editor,
            'Restaurant sales script'
        );

        $this->actingAs($editor)
            ->get(route('editor.materials.index', [
                'search' => 'Dental welcome',
            ]))
            ->assertOk()
            ->assertSee('Dental welcome script')
            ->assertDontSee('Restaurant sales script');
    }

    public function test_editor_can_filter_materials_by_type(): void
    {
        $editor = $this->createUser('editor');

        $this->createFixture(
            'script',
            'draft',
            $editor,
            'Script material'
        );

        $this->createFixture(
            'proposal',
            'draft',
            $editor,
            'Proposal material'
        );

        $this->actingAs($editor)
            ->get(route('editor.materials.index', [
                'type' => 'script',
            ]))
            ->assertOk()
            ->assertSee('Script material')
            ->assertDontSee('Proposal material');
    }

    /*
    |--------------------------------------------------------------------------
    | Create material page
    |--------------------------------------------------------------------------
    */

    public function test_guest_cannot_open_material_create_page(): void
    {
        $this->get(route('editor.materials.create'))
            ->assertRedirect(route('login'));
    }

    public function test_manager_cannot_open_material_create_page(): void
    {
        $manager = $this->createUser('manager');

        $this->actingAs($manager)
            ->get(route('editor.materials.create'))
            ->assertForbidden();
    }

    public function test_editor_can_open_material_create_page(): void
    {
        $editor = $this->createUser('editor');

        $this->actingAs($editor)
            ->get(route('editor.materials.create'))
            ->assertOk()
            ->assertSee('direction_id')
            ->assertSee('region_id')
            ->assertSee('language_id');
    }

    /*
    |--------------------------------------------------------------------------
    | Material details
    |--------------------------------------------------------------------------
    */

    public function test_editor_can_open_material_details(): void
    {
        $editor = $this->createUser('editor');

        $fixture = $this->createFixture(
            'script',
            'draft',
            $editor,
            'Material details test'
        );

        $this->actingAs($editor)
            ->get(route('editor.materials.show', $fixture['material_id']))
            ->assertOk()
            ->assertSee('Material details test')
            ->assertSee('Test script content');
    }

    public function test_admin_can_open_material_details(): void
    {
        $admin = $this->createUser('admin');

        $fixture = $this->createFixture(
            'script',
            'draft',
            $admin
        );

        $this->actingAs($admin)
            ->get(route('editor.materials.show', $fixture['material_id']))
            ->assertOk();
    }

    public function test_manager_cannot_open_editor_material_details(): void
    {
        $editor = $this->createUser('editor');
        $manager = $this->createUser('manager');

        $fixture = $this->createFixture(
            'script',
            'draft',
            $editor
        );

        $this->actingAs($manager)
            ->get(route('editor.materials.show', $fixture['material_id']))
            ->assertForbidden();
    }

    /*
    |--------------------------------------------------------------------------
    | Revision history
    |--------------------------------------------------------------------------
    */

    public function test_editor_can_open_material_revision_history(): void
    {
        $editor = $this->createUser('editor');

        $fixture = $this->createPublishedAndDraftFixture('script');

        $this->actingAs($editor)
            ->get(route('editor.materials.history', [
                'material' => $fixture['material_id'],
                'variant' => $fixture['variant_id'],
            ]))
            ->assertOk()
            ->assertSee('Published material')
            ->assertSee('Draft revision')
            ->assertSee('Test script content')
            ->assertSee('Draft script content');
    }

    public function test_manager_cannot_open_revision_history(): void
    {
        $editor = $this->createUser('editor');
        $manager = $this->createUser('manager');

        $fixture = $this->createFixture(
            'script',
            'published',
            $editor
        );

        $this->actingAs($manager)
            ->get(route('editor.materials.history', [
                'material' => $fixture['material_id'],
                'variant' => $fixture['variant_id'],
            ]))
            ->assertForbidden();
    }

    public function test_editor_cannot_open_history_of_another_material_variant(): void
    {
        $editor = $this->createUser('editor');

        $first = $this->createFixture(
            'script',
            'draft',
            $editor
        );

        $second = $this->createFixture(
            'script',
            'draft',
            $editor
        );

        $this->actingAs($editor)
            ->get(route('editor.materials.history', [
                'material' => $first['material_id'],
                'variant' => $second['variant_id'],
            ]))
            ->assertNotFound();
    }

    /*
    |--------------------------------------------------------------------------
    | Create revision page
    |--------------------------------------------------------------------------
    */

    public function test_editor_can_open_create_revision_page(): void
    {
        $editor = $this->createUser('editor');

        $fixture = $this->createFixture(
            'script',
            'draft',
            $editor
        );

        $this->actingAs($editor)
            ->get(route('editor.revisions.create', $fixture['variant_id']))
            ->assertOk()
            ->assertSee('title')
            ->assertSee('description');
    }

    public function test_manager_cannot_open_create_revision_page(): void
    {
        $editor = $this->createUser('editor');
        $manager = $this->createUser('manager');

        $fixture = $this->createFixture(
            'script',
            'draft',
            $editor
        );

        $this->actingAs($manager)
            ->get(route('editor.revisions.create', $fixture['variant_id']))
            ->assertForbidden();
    }

    /*
    |--------------------------------------------------------------------------
    | Edit draft revision page
    |--------------------------------------------------------------------------
    */

    public function test_editor_can_open_script_draft_edit_page(): void
    {
        $editor = $this->createUser('editor');

        $fixture = $this->createFixture(
            'script',
            'draft',
            $editor
        );

        $this->actingAs($editor)
            ->get(route('editor.revisions.edit', $fixture['revision_id']))
            ->assertOk()
            ->assertSee('Test script content')
            ->assertSee('First contact')
            ->assertSee('Phone');
    }

    public function test_editor_can_open_proposal_draft_edit_page(): void
    {
        $editor = $this->createUser('editor');

        $fixture = $this->createFixture(
            'proposal',
            'draft',
            $editor
        );

        $this->actingAs($editor)
            ->get(route('editor.revisions.edit', $fixture['revision_id']))
            ->assertOk()
            ->assertSee('test.pdf');
    }

    public function test_manager_cannot_open_draft_edit_page(): void
    {
        $editor = $this->createUser('editor');
        $manager = $this->createUser('manager');

        $fixture = $this->createFixture(
            'script',
            'draft',
            $editor
        );

        $this->actingAs($manager)
            ->get(route('editor.revisions.edit', $fixture['revision_id']))
            ->assertForbidden();
    }

    public function test_editor_cannot_open_published_revision_edit_page(): void
    {
        $editor = $this->createUser('editor');

        $fixture = $this->createFixture(
            'script',
            'published',
            $editor
        );

        $this->actingAs($editor)
            ->get(route('editor.revisions.edit', $fixture['revision_id']))
            ->assertForbidden();
    }
}