<?php

namespace Tests\Feature\Editor;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class EditorProposalWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('private');
    }

    public function test_editor_can_complete_proposal_publication_workflow(): void
    {
        $editor = $this->createUser('editor');
        $manager = $this->createUser('manager');

        $references = $this->createCatalogReferences();

        /*
         * 1. Создаём материал типа proposal.
         */
        $this->actingAs($editor)
            ->post(route('editor.materials.store'), [
                'direction_id' => $references['direction_id'],
                'product_id' => null,
                'type' => 'proposal',
                'title' => 'Test proposal material',
                'description' => 'Proposal workflow integration test',
                'region_id' => $references['region_id'],
                'language_id' => $references['language_id'],
            ])
            ->assertRedirect();

        $material = DB::table('materials')
            ->where('direction_id', $references['direction_id'])
            ->where('type', 'proposal')
            ->where('created_by', $editor->id)
            ->first();

        $this->assertNotNull($material);

        $variant = DB::table('material_variants')
            ->where('material_id', $material->id)
            ->first();

        $this->assertNotNull($variant);

        $revision = DB::table('material_revisions')
            ->where('material_variant_id', $variant->id)
            ->where('title', 'Test proposal material')
            ->first();

        $this->assertNotNull($revision);
        $this->assertSame('draft', $revision->status);

        /*
         * 2. Загружаем первый PDF.
         */
        $firstPdf = UploadedFile::fake()->create(
            'proposal-first.pdf',
            100,
            'application/pdf'
        );

        $this->actingAs($editor)
            ->post(
                route('editor.revisions.proposal.upload', $revision->id),
                ['file' => $firstPdf]
            )
            ->assertRedirect();

        $firstProposal = DB::table('proposals')
            ->where('revision_id', $revision->id)
            ->first();

        $this->assertNotNull($firstProposal);
        $this->assertSame('proposal-first.pdf', $firstProposal->original_filename);
        $this->assertTrue(
            Storage::disk('private')->exists($firstProposal->file_path)
        );

        $firstFilePath = $firstProposal->file_path;

        /*
         * 3. Повторно загружаем PDF.
         */
        $secondPdf = UploadedFile::fake()->create(
            'proposal-second.pdf',
            200,
            'application/pdf'
        );

        $this->actingAs($editor)
            ->post(
                route('editor.revisions.proposal.upload', $revision->id),
                ['file' => $secondPdf]
            )
            ->assertRedirect();

        $secondProposal = DB::table('proposals')
            ->where('revision_id', $revision->id)
            ->first();

        $this->assertNotNull($secondProposal);
        $this->assertSame('proposal-second.pdf', $secondProposal->original_filename);

        $this->assertNotSame(
            $firstFilePath,
            $secondProposal->file_path
        );

        $this->assertTrue(
            Storage::disk('private')->exists($secondProposal->file_path)
        );

        $this->assertFalse(
            Storage::disk('private')->exists($firstFilePath),
            'Previous PDF should be deleted after successful replacement.'
        );

        /*
         * 4. Публикуем предложение.
         */
        $this->actingAs($editor)
            ->post(route('editor.revisions.publish', $revision->id))
            ->assertRedirect();

        $publishedRevision = DB::table('material_revisions')
            ->where('id', $revision->id)
            ->first();

        $this->assertSame('published', $publishedRevision->status);

        $updatedVariant = DB::table('material_variants')
            ->where('id', $variant->id)
            ->first();

        $this->assertEquals(
            $revision->id,
            $updatedVariant->published_revision_id
        );

        /*
         * 5. Менеджер видит материал в каталоге.
         */
        $this->actingAs($manager)
            ->get(route('catalog.index'))
            ->assertOk()
            ->assertSee('Test proposal material');

        /*
         * 6. Менеджер может скачать опубликованный PDF.
         *
         * Используем маршрут скачивания из основного приложения.
         */
        $downloadResponse = $this->actingAs($manager)
            ->get(route('revisions.proposal.download', $revision->id));

        $downloadResponse->assertOk();

        /*
         * 7. Снимаем публикацию.
         */
        $this->actingAs($editor)
            ->post(route('editor.variants.unpublish', $variant->id))
            ->assertRedirect();

        $archivedRevision = DB::table('material_revisions')
            ->where('id', $revision->id)
            ->first();

        $this->assertSame('archived', $archivedRevision->status);

        $unpublishedVariant = DB::table('material_variants')
            ->where('id', $variant->id)
            ->first();

        $this->assertNull($unpublishedVariant->published_revision_id);

        /*
         * 8. После снятия публикации менеджер больше не может скачать PDF.
         */
        $this->actingAs($manager)
            ->get(route('revisions.proposal.download', $revision->id))
            ->assertForbidden();

        /*
         * 9. Сам PDF остаётся в хранилище:
         * снятие публикации не должно удалять историю материалов.
         */
        $this->assertTrue(
            Storage::disk('private')->exists($secondProposal->file_path)
        );
    }

    private function createUser(string $role): User
    {
        $user = User::factory()->create();

        DB::table('users')
            ->where('id', $user->id)
            ->update(['role' => $role]);

        $user->refresh();

        return $user;
    }

    private function createCatalogReferences(): array
    {
        $suffix = Str::lower(Str::random(8));

        $directionId = DB::table('directions')->insertGetId([
            'name' => 'Proposal Direction ' . $suffix,
            'slug' => 'proposal-direction-' . $suffix,
            'description' => 'Test direction',
            'sort_order' => 1,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $regionId = DB::table('regions')->insertGetId([
            'name' => 'Proposal Region ' . $suffix,
            'code' => strtoupper($suffix),
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $languageId = DB::table('languages')->insertGetId([
            'name' => 'Proposal Language ' . $suffix,
            'code' => strtoupper($suffix),
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [
            'direction_id' => $directionId,
            'region_id' => $regionId,
            'language_id' => $languageId,
        ];
    }
}
