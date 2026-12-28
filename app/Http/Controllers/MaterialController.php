<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Services\MaterialService;
use App\Services\ActivityLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Gate;

class MaterialController extends Controller
{
    /**
     * Создание материала вместе с первым черновиком.
     */
    public function store(
        Request $request,
        MaterialService $materialService
    ): JsonResponse {
        abort_unless(
            $request->user()->isEditor(),
            403,
            'Недостаточно прав.'
        );

        Gate::authorize('create', Material::class);
        $data = $request->validate([
            'direction_id' => ['required', 'integer', 'exists:directions,id'],
            'product_id' => [
                'nullable',
                'integer',
                Rule::exists('products', 'id')
                    ->where('direction_id', $request->input('direction_id')),
            ],
            'type' => ['required', Rule::in(['script', 'proposal'])],

            'region_id' => ['required', 'integer', 'exists:regions,id'],
            'language_id' => ['required', 'integer', 'exists:languages,id'],

            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        $revision = $materialService->createMaterialWithDraft(
            [
                'direction_id' => $data['direction_id'],
                'product_id' => $data['product_id'] ?? null,
                'type' => $data['type'],
            ],
            [
                'region_id' => $data['region_id'],
                'language_id' => $data['language_id'],
            ],
            [
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
            ],
            $request->user()
        );

        $material = $revision->variant->material;
        app(ActivityLogService::class)->log(
            $request->user(),
            'material.created',
            $material,
            [
                'type' => $material->type,
                'direction_id' => $material->direction_id,
                'product_id' => $material->product_id,
            ]
        );

        $revision->load([
            'variant.material',
            'creator',
        ]);

        return response()->json([
            'message' => 'Материал успешно создан.',
            'revision' => $revision,
        ], 201);
    }

    /**
     * Просмотр материала.
     */
    public function show(
        Request $request,
        Material $material
    ): JsonResponse {
        Gate::authorize('view', $material);
        $user = $request->user();

        $query = $material->load([
            'direction',
            'product',
        ]);
        if ($user->isEditor()) {
            $query->load([
                'variants.region',
                'variants.language',
                'variants.publishedRevision',
                'variants.revisions',
            ]);
        } else {
            $query->load([
                'variants' => function ($query) {
                    $query
                        ->whereNotNull('published_revision_id')
                        ->whereHas('publishedRevision', function ($revisionQuery) {
                            $revisionQuery->where('status', 'published');
                        });
                },
                'variants.region',
                'variants.language',
                'variants.publishedRevision',
            ]);
        }

        return response()->json([
            'material' => $query,
        ]);
    }
}
