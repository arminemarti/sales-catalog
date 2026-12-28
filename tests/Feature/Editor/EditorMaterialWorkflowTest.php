<?php

namespace Tests\Feature\Editor;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class EditorMaterialWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('private');
    }

    private function createUser(string $role): User
    {
        $user = User::factory()->create();

        DB::table('users')
            ->where('id', $user->id)
            ->update(['role' => $role]);

        return $user->fresh();
    }

    private function createCatalogReferences(): array
    {
        $suffix = strtolower(Str::random(8));
        $now = now();

        $directionId = DB::table('directions')->insertGetId([
            'name' => 'Workflow direction ' . $suffix,
            'slug' => 'workflow-' . $suffix,
            'sort_order' => 0,
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $regionId = DB::table('regions')->insertGetId([
            'name' => 'Workflow region ' . $suffix,
            'code' => strtoupper(substr($suffix, 0, 8)),
            'sort_order' => 0,
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $languageId = DB::table('languages')->insertGetId([
            'name' => 'Workflow language ' . $suffix,
            'code' => strtoupper(substr($suffix, 0, 8)),
            'sort_order' => 0,
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return [
            'direction_id' => $directionId,
            'region_id' => $regionId,
            'language_id' => $languageId,
        ];
    }

    public function test_editor_can_complete_script_publication_workflow(): void
    {
        $editor = $this->createUser('editor');
        $manager = $this->createUser('manager');

        $references = $this->createCatalogReferences();

        /*
         * 1. Создание материала и первой редакции.
         */
        $this->actingAs($editor)
            ->post(route('editor.materials.store'), [
                'direction_id' => $references['direction_id'],
                'product_id' => null,
                'type' => 'script',
                'region_id' => $references['region_id'],
                'language_id' => $references['language_id'],
                'title' => 'Workflow script version 1',
                'description' => 'First workflow revision',
            ])
            ->assertRedirect();

        $material = DB::table('materials')
            ->where('created_by', $editor->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($material);

        $variant = DB::table('material_variants')
            ->where('material_id', $material->id)
            ->first();

        $this->assertNotNull($variant);

        $firstRevision = DB::table('material_revisions')
            ->where('material_variant_id', $variant->id)
            ->where('version', 1)
            ->first();

        $this->assertNotNull($firstRevision);
        $this->assertSame('draft', $firstRevision->status);

        /*
         * 2. Сохранение содержимого первого сценария.
         */
        $this->put(
            route('editor.revisions.script.update', $firstRevision->id),
            [
                'content' => 'First published script content',
                'stage' => 'First contact',
                'channel' => 'Phone',
                'internal_notes' => 'First version notes',
            ]
        )->assertRedirect();

        $this->assertDatabaseHas('scripts', [
            'revision_id' => $firstRevision->id,
            'content' => 'First published script content',
        ]);

        /*
         * 3. Публикация первой редакции.
         */
        $this->post(
            route('editor.revisions.publish', $firstRevision->id)
        )->assertRedirect();

        $this->assertDatabaseHas('material_revisions', [
            'id' => $firstRevision->id,
            'status' => 'published',
        ]);

        $this->assertDatabaseHas('material_variants', [
            'id' => $variant->id,
            'published_revision_id' => $firstRevision->id,
        ]);

        /*
         * 4. Создание второй редакции.
         */
        $this->post(
            route('editor.revisions.store', $variant->id),
            [
                'title' => 'Workflow script version 2',
                'description' => 'Second workflow revision',
            ]
        )->assertRedirect();

        $secondRevision = DB::table('material_revisions')
            ->where('material_variant_id', $variant->id)
            ->where('version', 2)
            ->first();

        $this->assertNotNull($secondRevision);
        $this->assertSame('draft', $secondRevision->status);

        /*
         * 5. Сохранение второго сценария.
         */
        $this->put(
            route('editor.revisions.script.update', $secondRevision->id),
            [
                'content' => 'Second published script content',
                'stage' => 'Follow up',
                'channel' => 'Email',
                'internal_notes' => 'Second version notes',
            ]
        )->assertRedirect();

        $this->assertDatabaseHas('scripts', [
            'revision_id' => $secondRevision->id,
            'content' => 'Second published script content',
        ]);

        /*
         * 6. Публикация второй редакции.
         */
        $this->post(
            route('editor.revisions.publish', $secondRevision->id)
        )->assertRedirect();

        /*
         * Первая редакция должна стать архивной.
         */
        $this->assertDatabaseHas('material_revisions', [
            'id' => $firstRevision->id,
            'status' => 'archived',
        ]);

        /*
         * Вторая редакция должна стать опубликованной.
         */
        $this->assertDatabaseHas('material_revisions', [
            'id' => $secondRevision->id,
            'status' => 'published',
        ]);

        $this->assertDatabaseHas('material_variants', [
            'id' => $variant->id,
            'published_revision_id' => $secondRevision->id,
        ]);

        /*
         * 7. Менеджер должен видеть опубликованный материал.
         */
        $this->actingAs($manager)
            ->get(route('catalog.index'))
            ->assertOk()
            ->assertSee('Workflow script version 2');

        /*
         * 8. Редактор снимает вариант с публикации.
         */
        $this->actingAs($editor)
            ->post(
                route('editor.variants.unpublish', $variant->id)
            )
            ->assertRedirect();

        $this->assertDatabaseHas('material_variants', [
            'id' => $variant->id,
            'published_revision_id' => null,
        ]);

        $this->assertDatabaseHas('material_revisions', [
            'id' => $secondRevision->id,
            'status' => 'archived',
        ]);
    }
}
