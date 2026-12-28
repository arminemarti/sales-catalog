<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use App\Models\MaterialRevision;
use App\Models\MaterialVariant;
use App\Services\MaterialPublicationService;
use Illuminate\Validation\ValidationException;

class MaterialAccessAndPublicationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('private');
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    private function createUser(string $role = 'manager'): User
    {
        $user = User::factory()->create();

        DB::table('users')
            ->where('id', $user->id)
            ->update(['role' => $role]);

        return $user->fresh();
    }

    private function createFixture(
        string $type = 'script',
        string $status = 'draft',
        ?int $creatorId = null
    ): array {
        $creator = $creatorId
            ? User::findOrFail($creatorId)
            : $this->createUser('editor');

        $now = now();
        $suffix = strtolower(\Illuminate\Support\Str::random(6));

        $directionId = DB::table('directions')->insertGetId([
            'name' => 'Restaurants',
            'slug' => 'restaurants-' . $suffix,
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
            'name' => 'Armenia',
            'code' => 'AM' . strtoupper($suffix),
            'sort_order' => 0,
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $languageId = DB::table('languages')->insertGetId([
            'name' => 'Russian',
            'code' => 'ru' . strtoupper($suffix),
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
            'title' => 'Test material',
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

        if ($type === 'script' && $status === 'published') {
            DB::table('scripts')->insert([
                'revision_id' => $revisionId,
                'content' => 'Published test script',
                'stage' => 'First contact',
                'channel' => 'Phone',
                'internal_notes' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        if ($type === 'proposal' && $status === 'published') {
            $path = 'proposals/' . $revisionId . '/test.pdf';

            Storage::disk('private')->put(
                $path,
                '%PDF-1.4 test document'
            );

            DB::table('proposals')->insert([
                'revision_id' => $revisionId,
                'original_filename' => 'test.pdf',
                'file_path' => $path,
                'mime_type' => 'application/pdf',
                'file_size' => 23,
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

    private function createPublishedAndDraftFixture(
        string $type = 'script'
    ): array {
        $fixture = $this->createFixture($type, 'published');

        $now = now();

        $draftId = DB::table('material_revisions')->insertGetId([
            'material_variant_id' => $fixture['variant_id'],
            'version' => 2,
            'status' => 'draft',
            'title' => 'New revision',
            'description' => 'Draft description',
            'created_by' => $fixture['creator']->id,
            'saved_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $fixture['draft_id'] = $draftId;

        return $fixture;
    }

    /*
    |--------------------------------------------------------------------------
    | Authentication
    |--------------------------------------------------------------------------
    */

    public function test_guest_cannot_create_material(): void
    {
        $response = $this->post(route('materials.store'), []);

        $response->assertRedirect();

        $this->assertDatabaseCount('materials', 0);
    }

    /*
    |--------------------------------------------------------------------------
    | Material creation and visibility
    |--------------------------------------------------------------------------
    */

    public function test_manager_cannot_create_material(): void
    {
        $manager = $this->createUser('manager');

        $this->actingAs($manager)
            ->post(route('materials.store'), [])
            ->assertForbidden();
    }

    public function test_editor_can_create_material_with_first_draft(): void
    {
        $editor = $this->createUser('editor');

        $fixture = $this->createFixture();

        $response = $this->actingAs($editor)->post(
            route('materials.store'),
            [
                'direction_id' => $fixture['direction_id'],
                'product_id' => null,
                'type' => 'script',
                'region_id' => $fixture['region_id'],
                'language_id' => $fixture['language_id'],
                'title' => 'New sales script',
                'description' => 'Description',
            ]
        );

        $response->assertCreated()
            ->assertJsonPath('revision.status', 'draft')
            ->assertJsonPath('revision.version', 1);

        $this->assertDatabaseHas('materials', [
            'direction_id' => $fixture['direction_id'],
            'type' => 'script',
            'created_by' => $editor->id,
        ]);
    }

    public function test_manager_can_view_published_material(): void
    {
        $fixture = $this->createFixture('script', 'published');

        $manager = $this->createUser('manager');

        $this->actingAs($manager)
            ->get(route('materials.show', $fixture['material_id']))
            ->assertOk();
    }

    public function test_manager_cannot_view_material_without_published_revision(): void
    {
        $fixture = $this->createFixture('script', 'draft');

        $manager = $this->createUser('manager');

        $this->actingAs($manager)
            ->get(route('materials.show', $fixture['material_id']))
            ->assertForbidden();
    }

    /*
    |--------------------------------------------------------------------------
    | Revision creation and history
    |--------------------------------------------------------------------------
    */

    public function test_manager_cannot_create_revision(): void
    {
        $fixture = $this->createFixture();

        $manager = $this->createUser('manager');

        $this->actingAs($manager)
            ->post(
                route('revisions.store', $fixture['variant_id']),
                [
                    'title' => 'New revision',
                ]
            )
            ->assertForbidden();
    }

    public function test_editor_can_create_next_revision(): void
    {
        $fixture = $this->createFixture('script', 'published');

        $editor = $this->createUser('editor');

        $response = $this->actingAs($editor)->post(
            route('revisions.store', $fixture['variant_id']),
            [
                'title' => 'Version 2',
                'description' => 'Updated script',
            ]
        );

        $response->assertCreated()
            ->assertJsonPath('revision.version', 2)
            ->assertJsonPath('revision.status', 'draft');
    }

    public function test_editor_can_view_revision_history(): void
    {
        $fixture = $this->createFixture('script', 'published');

        $editor = $this->createUser('editor');

        $this->actingAs($editor)
            ->get(route('revisions.history', [
                'material' => $fixture['material_id'],
                'variant' => $fixture['variant_id'],
            ]))
            ->assertOk()
            ->assertJsonCount(1, 'revisions');
    }

    public function test_manager_cannot_view_revision_history(): void
    {
        $fixture = $this->createFixture('script', 'published');

        $manager = $this->createUser('manager');

        $this->actingAs($manager)
            ->get(route('revisions.history', [
                'material' => $fixture['material_id'],
                'variant' => $fixture['variant_id'],
            ]))
            ->assertForbidden();
    }

    public function test_history_rejects_variant_of_another_material(): void
    {
        $first = $this->createFixture('script', 'published');
        $second = $this->createFixture('script', 'published');

        $editor = $this->createUser('editor');

        $this->actingAs($editor)
            ->get(route('revisions.history', [
                'material' => $first['material_id'],
                'variant' => $second['variant_id'],
            ]))
            ->assertNotFound();
    }

    /*
    |--------------------------------------------------------------------------
    | Script content
    |--------------------------------------------------------------------------
    */

    public function test_editor_can_save_script_draft(): void
    {
        $fixture = $this->createFixture('script', 'draft');

        $editor = $this->createUser('editor');

        $this->actingAs($editor)
            ->put(
                route('revisions.script.save', $fixture['revision_id']),
                [
                    'content' => 'Hello, customer!',
                    'stage' => 'First contact',
                    'channel' => 'Phone',
                    'internal_notes' => 'Ask about requirements',
                ]
            )
            ->assertOk();

        $this->assertDatabaseHas('scripts', [
            'revision_id' => $fixture['revision_id'],
            'content' => 'Hello, customer!',
            'stage' => 'First contact',
            'channel' => 'Phone',
        ]);
    }

    public function test_manager_cannot_save_script(): void
    {
        $fixture = $this->createFixture('script', 'draft');

        $manager = $this->createUser('manager');

        $this->actingAs($manager)
            ->put(
                route('revisions.script.save', $fixture['revision_id']),
                [
                    'content' => 'Unauthorized content',
                ]
            )
            ->assertForbidden();
    }

    public function test_editor_cannot_change_published_script(): void
    {
        $fixture = $this->createFixture('script', 'published');

        $editor = $this->createUser('editor');

        $this->actingAs($editor)
            ->put(
                route('revisions.script.save', $fixture['revision_id']),
                [
                    'content' => 'Changed published content',
                ]
            )
            ->assertForbidden();

        $this->assertDatabaseHas('scripts', [
            'revision_id' => $fixture['revision_id'],
            'content' => 'Published test script',
        ]);
    }

    public function test_script_endpoint_rejects_proposal_revision(): void
    {
        $fixture = $this->createFixture('proposal', 'draft');

        $editor = $this->createUser('editor');

        $this->actingAs($editor)
            ->put(
                route('revisions.script.save', $fixture['revision_id']),
                [
                    'content' => 'Some text',
                ]
            )
            ->assertForbidden();
    }

    /*
    |--------------------------------------------------------------------------
    | Proposal PDF upload and download
    |--------------------------------------------------------------------------
    */

    public function test_editor_can_upload_pdf_to_draft(): void
    {
        $fixture = $this->createFixture('proposal', 'draft');

        $editor = $this->createUser('editor');

        $file = UploadedFile::fake()->createWithContent(
            'offer.pdf',
            "%PDF-1.4\nTest PDF content\n%%EOF"
        );

        $response = $this->actingAs($editor)->post(
            route('revisions.proposal.upload', $fixture['revision_id']),
            [
                'file' => $file,
            ]
        );

        $response->assertOk();

        $this->assertDatabaseHas('proposals', [
            'revision_id' => $fixture['revision_id'],
            'original_filename' => 'offer.pdf',
            'mime_type' => 'application/pdf',
        ]);

        $proposal = DB::table('proposals')
            ->where('revision_id', $fixture['revision_id'])
            ->first();

        Storage::disk('private')->assertExists($proposal->file_path);
    }

    public function test_manager_cannot_upload_pdf(): void
    {
        $fixture = $this->createFixture('proposal', 'draft');

        $manager = $this->createUser('manager');

        $file = UploadedFile::fake()->createWithContent(
            'offer.pdf',
            "%PDF-1.4\nTest PDF\n%%EOF"
        );

        $this->actingAs($manager)
            ->post(
                route('revisions.proposal.upload', $fixture['revision_id']),
                ['file' => $file]
            )
            ->assertForbidden();
    }

    public function test_upload_rejects_non_pdf_file(): void
    {
        $editor = $this->createUser('editor');

        $fixture = $this->createFixture('proposal', 'draft');

        $file = \Illuminate\Http\UploadedFile::fake()
            ->create('document.txt', 100, 'text/plain');

        $response = $this
            ->actingAs($editor)
            ->withHeader('Accept', 'application/json')
            ->post(
                route('revisions.proposal.upload', $fixture['revision_id']),
                ['file' => $file]
            );

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['file']);
    }

    public function test_manager_can_download_published_pdf(): void
    {
        $fixture = $this->createFixture('proposal', 'published');

        $manager = $this->createUser('manager');

        $this->actingAs($manager)
            ->get(route('revisions.proposal.download', $fixture['revision_id']))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_manager_cannot_download_draft_pdf(): void
    {
        $fixture = $this->createFixture('proposal', 'draft');

        $path = 'proposals/' . $fixture['revision_id'] . '/draft.pdf';

        Storage::disk('private')->put(
            $path,
            "%PDF-1.4\nDraft PDF\n%%EOF"
        );

        DB::table('proposals')->insert([
            'revision_id' => $fixture['revision_id'],
            'original_filename' => 'draft.pdf',
            'file_path' => $path,
            'mime_type' => 'application/pdf',
            'file_size' => 20,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $manager = $this->createUser('manager');

        $this->actingAs($manager)
            ->get(route('revisions.proposal.download', $fixture['revision_id']))
            ->assertForbidden();
    }

    public function test_editor_can_download_draft_pdf(): void
    {
        $fixture = $this->createFixture('proposal', 'draft');

        $path = 'proposals/' . $fixture['revision_id'] . '/draft.pdf';

        Storage::disk('private')->put(
            $path,
            "%PDF-1.4\nDraft PDF\n%%EOF"
        );

        DB::table('proposals')->insert([
            'revision_id' => $fixture['revision_id'],
            'original_filename' => 'draft.pdf',
            'file_path' => $path,
            'mime_type' => 'application/pdf',
            'file_size' => 20,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $editor = $this->createUser('editor');

        $this->actingAs($editor)
            ->get(route('revisions.proposal.download', $fixture['revision_id']))
            ->assertOk();
    }

    /*
    |--------------------------------------------------------------------------
    | Publishing
    |--------------------------------------------------------------------------
    */

    public function test_editor_cannot_publish_empty_script(): void
    {
        $fixture = $this->createFixture('script', 'draft');

        $editor = $this->createUser('editor');

        $this->actingAs($editor)
            ->post(route('revisions.publish', $fixture['revision_id']))
            ->assertForbidden();

        $this->assertDatabaseHas('material_revisions', [
            'id' => $fixture['revision_id'],
            'status' => 'draft',
        ]);
    }

    public function test_editor_can_publish_script_and_archive_previous_revision(): void
    {
        $fixture = $this->createPublishedAndDraftFixture('script');

        DB::table('scripts')->insert([
            'revision_id' => $fixture['draft_id'],
            'content' => 'New script content',
            'stage' => 'Negotiation',
            'channel' => 'Phone',
            'internal_notes' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $editor = $this->createUser('editor');

        $this->actingAs($editor)
            ->post(route('revisions.publish', $fixture['draft_id']))
            ->assertOk();

        $this->assertDatabaseHas('material_revisions', [
            'id' => $fixture['revision_id'],
            'status' => 'archived',
        ]);

        $this->assertDatabaseHas('material_revisions', [
            'id' => $fixture['draft_id'],
            'status' => 'published',
        ]);

        $this->assertDatabaseHas('material_variants', [
            'id' => $fixture['variant_id'],
            'published_revision_id' => $fixture['draft_id'],
        ]);
    }

    public function test_manager_cannot_publish_revision(): void
    {
        $fixture = $this->createFixture('script', 'draft');

        $manager = $this->createUser('manager');

        $this->actingAs($manager)
            ->post(route('revisions.publish', $fixture['revision_id']))
            ->assertForbidden();
    }

    public function test_admin_can_publish_revision(): void
    {
        $fixture = $this->createFixture('script', 'draft');

        DB::table('scripts')->insert([
            'revision_id' => $fixture['revision_id'],
            'content' => 'Script content',
            'stage' => 'First contact',
            'channel' => 'Phone',
            'internal_notes' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $admin = $this->createUser('admin');

        $this->actingAs($admin)
            ->post(route('revisions.publish', $fixture['revision_id']))
            ->assertOk();

        $this->assertDatabaseHas('material_revisions', [
            'id' => $fixture['revision_id'],
            'status' => 'published',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Unpublishing
    |--------------------------------------------------------------------------
    */

    public function test_editor_can_unpublish_variant(): void
    {
        $fixture = $this->createFixture('script', 'published');

        $editor = $this->createUser('editor');

        $this->actingAs($editor)
            ->post(route('variants.unpublish', $fixture['variant_id']))
            ->assertOk();

        $this->assertDatabaseHas('material_revisions', [
            'id' => $fixture['revision_id'],
            'status' => 'archived',
        ]);

        $this->assertDatabaseHas('material_variants', [
            'id' => $fixture['variant_id'],
            'published_revision_id' => null,
        ]);
    }

    public function test_manager_cannot_unpublish_variant(): void
    {
        $fixture = $this->createFixture('script', 'published');

        $manager = $this->createUser('manager');

        $this->actingAs($manager)
            ->post(route('variants.unpublish', $fixture['variant_id']))
            ->assertForbidden();
    }

    public function test_material_creation_is_logged(): void
    {
        $editor = $this->createUser('editor');

        // Создаём fixture, чтобы получить существующие направление,
        // регион и язык для нового материала.
        $fixture = $this->createFixture('script', 'draft');

        $response = $this->actingAs($editor)->post(
            route('materials.store'),
            [
                'direction_id' => $fixture['direction_id'],
                'region_id' => $fixture['region_id'],
                'language_id' => $fixture['language_id'],
                'type' => 'script',
                'title' => 'Test material',
                'description' => 'Test description',
            ]
        );

        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $editor->id,
            'action' => 'material.created',
        ]);

        $log = DB::table('activity_logs')
            ->where('user_id', $editor->id)
            ->where('action', 'material.created')
            ->latest('id')
            ->first();

        $this->assertNotNull($log);
        $this->assertNotNull($log->material_id);
    }

    public function test_script_saving_is_logged(): void
    {
        $editor = $this->createUser('editor');
        $fixture = $this->createFixture('script', 'draft');

        $this->actingAs($editor)
            ->put(
                route('revisions.script.save', $fixture['revision_id']),
                [
                    'content' => 'Test script content',
                    'stage' => 'First contact',
                    'channel' => 'Phone',
                    'internal_notes' => 'Test notes',
                ]
            )
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $editor->id,
            'material_id' => $fixture['material_id'],
            'action' => 'revision.script_saved',
        ]);
    }

    public function test_pdf_upload_is_logged(): void
    {
        Storage::fake('private');

        $editor = $this->createUser('editor');
        $fixture = $this->createFixture('proposal', 'draft');

        $file = UploadedFile::fake()->create(
            'proposal.pdf',
            100,
            'application/pdf'
        );

        $this->actingAs($editor)
            ->post(
                route('revisions.proposal.upload', $fixture['revision_id']),
                ['file' => $file]
            )
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $editor->id,
            'material_id' => $fixture['material_id'],
            'action' => 'revision.proposal_uploaded',
        ]);
    }

    public function test_publishing_revision_is_logged(): void
    {
        $editor = $this->createUser('editor');
        $fixture = $this->createFixture('script', 'draft');

        // Сначала сохраняем содержимое редакции.
        $this->actingAs($editor)
            ->put(
                route('revisions.script.save', $fixture['revision_id']),
                [
                    'content' => 'Script content for publication',
                    'stage' => 'First contact',
                    'channel' => 'Phone',
                    'internal_notes' => 'Notes',
                ]
            )
            ->assertSessionHasNoErrors();

        // Затем публикуем редакцию.
        $this->post(
            route('revisions.publish', $fixture['revision_id'])
        )->assertSessionHasNoErrors();

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $editor->id,
            'material_id' => $fixture['material_id'],
            'action' => 'revision.published',
        ]);
        $log = DB::table('activity_logs')
            ->where('action', 'revision.published')
            ->where('user_id', $editor->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($log);

        $metadata = json_decode($log->metadata, true);

        $this->assertSame(
            $fixture['revision_id'],
            $metadata['revision_id']
        );
    }

    public function test_unpublishing_variant_is_logged(): void
    {
        $editor = $this->createUser('editor');
        $fixture = $this->createFixture('script', 'published');

        $this->actingAs($editor)
            ->post(
                route('variants.unpublish', $fixture['variant_id'])
            )
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $editor->id,
            'material_id' => $fixture['material_id'],
            'action' => 'variant.unpublished',
        ]);
    }

    public function test_manager_cannot_publish_revision_and_no_activity_log_is_created(): void
    {
        $manager = $this->createUser('manager');

        $fixture = $this->createFixture('script', 'draft');

        $logsBefore = DB::table('activity_logs')
            ->where('action', 'revision.published')
            ->count();

        $response = $this
            ->actingAs($manager)
            ->post(
                route('revisions.publish', $fixture['revision_id'])
            );

        $response->assertForbidden();

        $logsAfter = DB::table('activity_logs')
            ->where('action', 'revision.published')
            ->count();

        $this->assertSame(
            $logsBefore,
            $logsAfter,
            'A failed publication must not create an activity log.'
        );

        $this->assertDatabaseMissing('activity_logs', [
            'user_id' => $manager->id,
            'material_id' => $fixture['material_id'],
            'action' => 'revision.published',
        ]);
    }

    public function test_manager_cannot_upload_proposal_and_no_activity_log_is_created(): void
    {
        Storage::fake('private');

        $manager = $this->createUser('manager');

        $fixture = $this->createFixture('proposal', 'draft');

        $file = UploadedFile::fake()->create(
            'proposal.pdf',
            100,
            'application/pdf'
        );

        $response = $this
            ->actingAs($manager)
            ->post(
                route('revisions.proposal.upload', $fixture['revision_id']),
                ['file' => $file]
            );

        $response->assertForbidden();

        $this->assertDatabaseMissing('activity_logs', [
            'user_id' => $manager->id,
            'material_id' => $fixture['material_id'],
            'action' => 'revision.proposal_uploaded',
        ]);

        $this->assertDatabaseMissing('proposals', [
            'revision_id' => $fixture['revision_id'],
        ]);

        $this->assertSame(
            [],
            Storage::disk('private')->allFiles()
        );
    }

    public function test_manager_cannot_save_script_and_no_activity_log_is_created(): void
    {
        $manager = $this->createUser('manager');

        $fixture = $this->createFixture('script', 'draft');

        $response = $this
            ->actingAs($manager)
            ->put(
                route('revisions.script.save', $fixture['revision_id']),
                [
                    'content' => 'Unauthorized content',
                    'stage' => 'First contact',
                    'channel' => 'Phone',
                ]
            );

        $response->assertForbidden();

        $this->assertDatabaseMissing('activity_logs', [
            'user_id' => $manager->id,
            'material_id' => $fixture['material_id'],
            'action' => 'revision.script_saved',
        ]);

        $this->assertDatabaseMissing('scripts', [
            'revision_id' => $fixture['revision_id'],
        ]);
    }
    public function test_publish_rejects_revision_belonging_to_another_variant(): void
    {
        // Вариант A с черновиком.
        $first = $this->createFixture('script', 'draft');

        // Вариант B с опубликованной редакцией.
        $second = $this->createFixture('script', 'published');

        // Сохраняем содержимое черновика A.
        DB::table('scripts')->insert([
            'revision_id' => $first['revision_id'],
            'content' => 'New script content',
            'stage' => 'Negotiation',
            'channel' => 'Phone',
            'internal_notes' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Имитируем повреждённую связь:
        // вариант A указывает на опубликованную редакцию B.
        DB::table('material_variants')
            ->where('id', $first['variant_id'])
            ->update([
                'published_revision_id' => $second['revision_id'],
            ]);

        try {
            app(MaterialPublicationService::class)->publish(
                MaterialRevision::findOrFail($first['revision_id'])
            );

            $this->fail('Публикация должна завершиться ошибкой.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('revision', $exception->errors());
        }

        // Редакция B не должна быть архивирована.
        $this->assertDatabaseHas('material_revisions', [
            'id' => $second['revision_id'],
            'status' => 'published',
        ]);

        // Черновик A должен остаться черновиком.
        $this->assertDatabaseHas('material_revisions', [
            'id' => $first['revision_id'],
            'status' => 'draft',
        ]);

        // Повреждённая ссылка не должна измениться.
        $this->assertDatabaseHas('material_variants', [
            'id' => $first['variant_id'],
            'published_revision_id' => $second['revision_id'],
        ]);

        // Собственная публикация B остаётся нетронутой.
        $this->assertDatabaseHas('material_variants', [
            'id' => $second['variant_id'],
            'published_revision_id' => $second['revision_id'],
        ]);
    }

    public function test_unpublish_rejects_revision_belonging_to_another_variant(): void
    {
        $first = $this->createFixture('script', 'draft');
        $second = $this->createFixture('script', 'published');

        // Вариант A ошибочно ссылается на редакцию B.
        DB::table('material_variants')
            ->where('id', $first['variant_id'])
            ->update([
                'published_revision_id' => $second['revision_id'],
            ]);

        try {
            app(MaterialPublicationService::class)->unpublish(
                MaterialVariant::findOrFail($first['variant_id'])
            );

            $this->fail('Снятие с публикации должно завершиться ошибкой.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('revision', $exception->errors());
        }

        // Редакция B остаётся опубликованной.
        $this->assertDatabaseHas('material_revisions', [
            'id' => $second['revision_id'],
            'status' => 'published',
        ]);

        // Ссылка варианта A не должна быть очищена.
        $this->assertDatabaseHas('material_variants', [
            'id' => $first['variant_id'],
            'published_revision_id' => $second['revision_id'],
        ]);

        // Вариант B по-прежнему указывает на собственную редакцию.
        $this->assertDatabaseHas('material_variants', [
            'id' => $second['variant_id'],
            'published_revision_id' => $second['revision_id'],
        ]);
    }

    public function test_failed_publication_rolls_back_previous_revision_archiving(): void
    {
        // Есть опубликованная редакция и новый черновик одного варианта.
        $fixture = $this->createPublishedAndDraftFixture('script');

        // Намеренно не добавляем содержимое скрипта в черновик.
        // Сервис успеет архивировать старую редакцию,
        // но затем должен выбросить исключение из-за отсутствия содержимого.

        try {
            app(MaterialPublicationService::class)->publish(
                MaterialRevision::findOrFail($fixture['draft_id'])
            );

            $this->fail('Публикация пустого черновика должна завершиться ошибкой.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('content', $exception->errors());
        }

        // Транзакция должна восстановить статус предыдущей редакции.
        $this->assertDatabaseHas('material_revisions', [
            'id' => $fixture['revision_id'],
            'status' => 'published',
        ]);

        // Новый черновик остаётся черновиком.
        $this->assertDatabaseHas('material_revisions', [
            'id' => $fixture['draft_id'],
            'status' => 'draft',
        ]);

        // Указатель варианта остаётся прежним.
        $this->assertDatabaseHas('material_variants', [
            'id' => $fixture['variant_id'],
            'published_revision_id' => $fixture['revision_id'],
        ]);
    }
}
