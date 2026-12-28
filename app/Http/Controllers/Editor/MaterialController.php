<?php

namespace App\Http\Controllers\Editor;

use App\Http\Controllers\Controller;
use App\Models\Direction;
use App\Models\Language;
use App\Models\Material;
use App\Models\MaterialVariant;
use App\Models\Product;
use App\Models\Region;
use App\Services\ActivityLogService;
use App\Services\MaterialService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class MaterialController extends Controller
{
    /**
     * Список материалов редактора.
     */
    public function index(Request $request)
    {
        abort_unless($request->user()->isEditor(), 403);

        $query = Material::query()
            ->with([
                'direction',
                'product',
                'creator',
                'variants.region',
                'variants.language',
                'variants.publishedRevision',
                'variants.latestRevision',
            ])
            ->withCount('variants');

        if ($search = trim((string) $request->query('search'))) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('variants.revisions', function ($revisionQuery) use ($search) {
                    $revisionQuery->where('title', 'like', "%{$search}%");
                })
                ->orWhereHas('direction', function ($directionQuery) use ($search) {
                    $directionQuery->where('name', 'like', "%{$search}%");
                })
                ->orWhereHas('product', function ($productQuery) use ($search) {
                    $productQuery->where('name', 'like', "%{$search}%");
                });
            });
        }

        if ($request->filled('direction_id')) {
            $query->where('direction_id', $request->integer('direction_id'));
        }

        if ($request->filled('type')) {
            $query->where('type', $request->query('type'));
        }

        if ($request->query('status') === 'published') {
            $query->whereHas('variants', function ($variantQuery) {
                $variantQuery->whereNotNull('published_revision_id');
            });
        } elseif ($request->query('status') === 'draft') {
            $query->whereHas('variants.revisions', function ($revisionQuery) {
                $revisionQuery->where('status', 'draft');
            });
        }

        $materials = $query
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $directions = Direction::query()
            ->orderBy('name')
            ->get();

        return view('editor.materials.index', compact(
            'materials',
            'directions'
        ));
    }

    /**
     * Форма создания материала.
     */
    public function create(Request $request)
    {
        abort_unless($request->user()->isEditor(), 403);

        return view('editor.materials.create', [
            'directions' => Direction::active()->orderBy('name')->get(),
            'products' => Product::active()->orderBy('name')->get(),
            'regions' => Region::active()->orderBy('name')->get(),
            'languages' => Language::active()->orderBy('name')->get(),
        ]);
    }

    /**
     * Создание материала, варианта и первой редакции.
     */
    public function store(
        Request $request,
        MaterialService $materialService,
        ActivityLogService $activityLog
    ) {
        Gate::authorize('create', Material::class);

        $validated = $request->validate([
            'direction_id' => [
                'required',
                'integer',
                Rule::exists('directions', 'id')->where('is_active', true),
            ],
            'product_id' => [
                'nullable',
                'integer',
                Rule::exists('products', 'id')
                    ->where('direction_id', $request->input('direction_id'))
                    ->where('is_active', true),
            ],
            'type' => [
                'required',
                Rule::in([
                    Material::TYPE_SCRIPT,
                    Material::TYPE_PROPOSAL,
                ]),
            ],
            'region_id' => [
                'required',
                'integer',
                Rule::exists('regions', 'id')->where('is_active', true),
            ],
            'language_id' => [
                'required',
                'integer',
                Rule::exists('languages', 'id')->where('is_active', true),
            ],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
        ]);

        $revision = $materialService->createMaterialWithDraft(
            [
                'direction_id' => $validated['direction_id'],
                'product_id' => $validated['product_id'] ?? null,
                'type' => $validated['type'],
            ],
            [
                'region_id' => $validated['region_id'],
                'language_id' => $validated['language_id'],
            ],
            [
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
            ],
            $request->user()
        );

        $material = $revision->variant->material;

        $activityLog->log(
            $request->user(),
            'material.created',
            $material,
            [
                'revision_id' => $revision->id,
                'title' => $revision->title,
            ]
        );

        return redirect()
            ->route('editor.materials.show', $material)
            ->with('success', 'Материал создан. Первая редакция сохранена как черновик.');
    }

    /**
     * Просмотр материала и его вариантов.
     */
    public function show(Material $material, Request $request)
    {
        Gate::authorize('view', $material);

        abort_unless($request->user()->isEditor(), 403);

        $material->load([
            'direction',
            'product',
            'creator',
            'variants.region',
            'variants.language',
            'variants.publishedRevision',
            'variants.revisions.creator',
            'variants.revisions.script',
            'variants.revisions.proposal',
        ]);

        return view('editor.materials.show', compact('material'));
    }

    /**
     * Форма создания новой редакции варианта.
     */
    public function createRevision(
        MaterialVariant $variant,
        Request $request
    ) {
        Gate::authorize('createRevision', $variant);

        $variant->load('material');

        return view('editor.revisions.create', compact('variant'));
    }

    /**
     * Создание новой редакции.
     */
    public function storeRevision(
        MaterialVariant $variant,
        Request $request,
        MaterialService $materialService,
        ActivityLogService $activityLog
    ) {
        Gate::authorize('createRevision', $variant);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
        ]);

        $revision = $materialService->createDraft(
            $variant,
            $validated,
            $request->user()
        );

        $activityLog->log(
            $request->user(),
            'revision.created',
            $variant->material,
            [
                'revision_id' => $revision->id,
                'version' => $revision->version,
            ]
        );

        return redirect()
            ->route('editor.revisions.edit', $revision)
            ->with('success', 'Новая редакция создана.');
    }

    /**
     * История редакций варианта.
     */
    public function history(
        Material $material,
        MaterialVariant $variant
    ) {
        Gate::authorize('viewHistory', $material);

        abort_unless(
            $variant->material_id === $material->id,
            404
        );

        $variant->load([
            'region',
            'language',
            'revisions.creator',
            'revisions.script',
            'revisions.proposal',
        ]);

        $variant->setRelation(
            'revisions',
            $variant->revisions->sortByDesc('version')->values()
        );

        return view('editor.materials.history', compact(
            'material',
            'variant'
        ));
    }
}
