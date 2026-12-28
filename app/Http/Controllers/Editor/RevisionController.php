<?php

namespace App\Http\Controllers\Editor;

use App\Http\Controllers\Controller;
use App\Models\MaterialRevision;
use App\Models\MaterialVariant;
use App\Services\ActivityLogService;
use App\Services\MaterialPublicationService;
use App\Services\RevisionContentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class RevisionController extends Controller
{
    /**
     * Форма редактирования черновика.
     */
    public function edit(MaterialRevision $revision)
    {
        Gate::authorize('update', $revision);

        $revision->load([
            'variant.material.direction',
            'variant.material.product',
            'variant.region',
            'variant.language',
            'script',
            'proposal',
            'creator',
        ]);

        return view('editor.revisions.edit', compact('revision'));
    }

    /**
     * Сохранение сценария.
     */
    public function updateScript(
        Request $request,
        MaterialRevision $revision,
        RevisionContentService $contentService,
        ActivityLogService $activityLog
    ) {
        Gate::authorize('saveScript', $revision);

        $validated = $request->validate([
            'content' => ['required', 'string'],
            'stage' => ['nullable', 'string', 'max:255'],
            'channel' => ['nullable', 'string', 'max:255'],
            'internal_notes' => ['nullable', 'string'],
        ]);

        $contentService->saveScript($revision, $validated);

        $activityLog->log(
            $request->user(),
            'revision.script_saved',
            $revision->variant->material,
            [
                'revision_id' => $revision->id,
                'version' => $revision->version,
            ]
        );

        return redirect()
            ->route('editor.revisions.edit', $revision)
            ->with('success', 'Сценарий успешно сохранён.');
    }

    /**
     * Загрузка PDF коммерческого предложения.
     */
    public function uploadProposal(
        Request $request,
        MaterialRevision $revision,
        RevisionContentService $contentService,
        ActivityLogService $activityLog
    ) {
        Gate::authorize('uploadProposal', $revision);

        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:pdf', 'max:25600'],
        ]);

        $contentService->saveProposal(
            $revision,
            $validated['file']
        );

        $activityLog->log(
            $request->user(),
            'revision.proposal_uploaded',
            $revision->variant->material,
            [
                'revision_id' => $revision->id,
                'version' => $revision->version,
            ]
        );

        return redirect()
            ->route('editor.revisions.edit', $revision)
            ->with('success', 'PDF успешно загружен.');
    }

    /**
     * Публикация редакции.
     */
    public function publish(
        Request $request,
        MaterialRevision $revision,
        MaterialPublicationService $publicationService,
        ActivityLogService $activityLog
    ) {
        Gate::authorize('publish', $revision);

        $revision = $publicationService->publish($revision);

        $activityLog->log(
            $request->user(),
            'revision.published',
            $revision->variant->material,
            [
                'revision_id' => $revision->id,
                'version' => $revision->version,
                'variant_id' => $revision->material_variant_id,
            ]
        );

        return redirect()
            ->route('editor.materials.show', $revision->variant->material)
            ->with('success', 'Редакция успешно опубликована.');
    }

    /**
     * Снятие варианта с публикации.
     */
    public function unpublish(
        Request $request,
        MaterialVariant $variant,
        MaterialPublicationService $publicationService,
        ActivityLogService $activityLog
    ) {
        Gate::authorize('unpublish', $variant);

        $variant->load('material');

        $publishedRevisionId = $variant->published_revision_id;

        $publicationService->unpublish($variant);

        $activityLog->log(
            $request->user(),
            'variant.unpublished',
            $variant->material,
            [
                'variant_id' => $variant->id,
                'published_revision_id' => $publishedRevisionId,
            ]
        );

        return redirect()
            ->route('editor.materials.show', $variant->material)
            ->with('success', 'Вариант материала снят с публикации.');
    }
}
