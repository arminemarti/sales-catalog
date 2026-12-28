<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\MaterialRevision;
use App\Models\MaterialVariant;
use App\Services\MaterialPublicationService;
use App\Services\MaterialService;
use App\Services\RevisionContentService;
use App\Services\ActivityLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Gate;

class MaterialRevisionController extends Controller
{
    /**
     * Создание новой редакции для существующего варианта.
     */
    public function store(
        Request $request,
        MaterialVariant $variant,
        MaterialService $materialService
    ): JsonResponse {

        Gate::authorize('createRevision', $variant);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        $revision = $materialService->createDraft(
            $variant,
            $data,
            $request->user()
        );

        return response()->json([
            'message' => 'Черновик успешно создан.',
            'revision' => $revision,
        ], 201);
    }

    /**
     * Сохранение содержимого скрипта.
     */
    public function saveScript(
        Request $request,
        MaterialRevision $revision,
        RevisionContentService $contentService
    ): JsonResponse {
        Gate::authorize('saveScript', $revision);

        $script = $contentService->saveScript(
            $revision,
            $request->all()
        );

        app(ActivityLogService::class)->log(
            $request->user(),
            'revision.script_saved',
            $revision->variant->material,
            [
                'revision_id' => $revision->id,
                'version' => $revision->version,
            ]
        );

        return response()->json([
            'message' => 'Скрипт успешно сохранён.',
            'script' => $script,
        ]);
    }

    /**
     * Загрузка PDF коммерческого предложения.
     */
    public function uploadProposal(
        Request $request,
        MaterialRevision $revision,
        RevisionContentService $contentService
    ): JsonResponse {
        Gate::authorize('uploadProposal', $revision);

        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:pdf', 'max:25600'],
        ]);

        $proposal = $contentService->saveProposal(
            $revision,
            $validated['file']
        );
        app(ActivityLogService::class)->log(
            $request->user(),
            'revision.proposal_uploaded',
            $revision->variant->material,
            [
                'revision_id' => $revision->id,
                'version' => $revision->version,
            ]
        );

        return response()->json([
            'message' => 'PDF успешно загружен.',
            'proposal' => $proposal,
        ]);
    }

    /**
     * Публикация редакции.
     */
    public function publish(
        Request $request,
        MaterialRevision $revision,
        MaterialPublicationService $publicationService
    ): JsonResponse {
        Gate::authorize('publish', $revision);

        $revision = $publicationService->publish($revision);

        app(ActivityLogService::class)->log(
            $request->user(),
            'revision.published',
            $revision->variant->material,
            [
                'revision_id' => $revision->id,
                'version' => $revision->version,
                'variant_id' => $revision->material_variant_id,
            ]
        );

        return response()->json([
            'message' => 'Редакция успешно опубликована.',
            'revision' => $revision,
        ]);
    }

    /**
     * Снятие варианта материала с публикации.
     */
    public function unpublish(
        Request $request,
        MaterialVariant $variant,
        MaterialPublicationService $publicationService
    ): JsonResponse {
        Gate::authorize('unpublish', $variant);
        $publishedRevisionId = $variant->published_revision_id;

        $publicationService->unpublish($variant);

        app(ActivityLogService::class)->log(
            $request->user(),
            'variant.unpublished',
            $variant->material,
            [
                'variant_id' => $variant->id,
                'published_revision_id' => $publishedRevisionId,
            ]
        );

        return response()->json([
            'message' => 'Материал снят с публикации.',
        ]);
    }

    /**
     * История редакций варианта.
     */
    public function history(
        Request $request,
        Material $material,
        MaterialVariant $variant
    ): JsonResponse {
        Gate::authorize('viewHistory', $material);

        abort_unless(
            $variant->material_id === $material->id,
            404
        );

        $revisions = $variant->revisions()
            ->with('creator')
            ->orderByDesc('version')
            ->get();

        return response()->json([
            'material_id' => $material->id,
            'variant_id' => $variant->id,
            'revisions' => $revisions,
        ]);
    }

    /**
     * Защищённое скачивание PDF.
     */

    public function downloadProposal(
        Request $request,
        MaterialRevision $revision
    ) {
        Gate::authorize('downloadProposal', $revision);

        $proposal = $revision->proposal;

        abort_unless($proposal, 404);

        $disk = Storage::disk('private');

        abort_unless(
            $disk->exists($proposal->file_path),
            404,
            'Файл не найден.'
        );

        return $disk->download(
            $proposal->file_path,
            $proposal->original_filename,
            [
                'Content-Type' => 'application/pdf',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }


    /**
     * Проверка роли редактора или администратора.
     */
    private function authorizeEditor(Request $request): void
    {
        abort_unless(
            $request->user() && $request->user()->isEditor(),
            403,
            'Недостаточно прав.'
        );
    }
}
