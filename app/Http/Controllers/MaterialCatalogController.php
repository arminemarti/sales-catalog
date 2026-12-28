<?php

namespace App\Http\Controllers;

use App\Models\Direction;
use App\Models\Language;
use App\Models\Material;
use App\Models\MaterialRevision;
use App\Models\Product;
use App\Models\Region;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class MaterialCatalogController extends Controller
{
    /**
     * Каталог материалов с поиском и фильтрами.
     */
    public function index(Request $request)
    {
        Gate::authorize('viewAny', Material::class);

        $user = $request->user();

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'direction_id' => ['nullable', 'integer', 'exists:directions,id'],
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'region_id' => ['nullable', 'integer', 'exists:regions,id'],
            'language_id' => ['nullable', 'integer', 'exists:languages,id'],
            'type' => [
                'nullable',
                Rule::in([
                    Material::TYPE_SCRIPT,
                    Material::TYPE_PROPOSAL,
                ]),
            ],
        ]);

        $isEditor = $user->isEditor();

        $variantFilter = function ($query) use ($filters, $isEditor) {
            if (!$isEditor) {
                $query->whereNotNull('published_revision_id')
                    ->whereHas('publishedRevision', function (Builder $revision) {
                        $revision->where(
                            'status',
                            MaterialRevision::STATUS_PUBLISHED
                        );
                    });
            }

            if (!empty($filters['region_id'])) {
                $query->where('region_id', $filters['region_id']);
            }

            if (!empty($filters['language_id'])) {
                $query->where('language_id', $filters['language_id']);
            }
        };

        $materials = Material::query()
            ->with([
                'direction',
                'product',
                'variants' => function ($query) use ($variantFilter, $isEditor) {
                    $variantFilter($query);

                    $query->with([
                        'region',
                        'language',
                        'publishedRevision',
                        'latestRevision',
                    ]);
                },
            ])
            ->whereHas('variants', $variantFilter)

            ->when(
                !empty($filters['direction_id']),
                fn(Builder $query) => $query->where(
                    'direction_id',
                    $filters['direction_id']
                )
            )

            ->when(
                !empty($filters['product_id']),
                fn(Builder $query) => $query->where(
                    'product_id',
                    $filters['product_id']
                )
            )

            ->when(
                !empty($filters['type']),
                fn(Builder $query) => $query->where(
                    'type',
                    $filters['type']
                )
            )


            ->when(
                !empty($filters['q']),
                function (Builder $query) use ($filters, $isEditor, $variantFilter) {
                    $search = trim($filters['q']);

                    $query->whereHas(
                        'variants',
                        function (Builder $variantQuery) use ($variantFilter, $search, $isEditor) {
                            // Применяем регион, язык и правила публикации
                            // к тому же варианту, в котором ищем заголовок.
                            $variantFilter($variantQuery);

                            if ($isEditor) {
                                $variantQuery->whereHas(
                                    'revisions',
                                    function (Builder $revisionQuery) use ($search) {
                                        $revisionQuery->where(
                                            'title',
                                            'like',
                                            '%' . $search . '%'
                                        );
                                    }
                                );
                            } else {
                                $variantQuery->whereHas(
                                    'publishedRevision',
                                    function (Builder $revisionQuery) use ($search) {
                                        $revisionQuery
                                            ->where(
                                                'status',
                                                MaterialRevision::STATUS_PUBLISHED
                                            )
                                            ->where(
                                                'title',
                                                'like',
                                                '%' . $search . '%'
                                            );
                                    }
                                );
                            }
                        }
                    );
                }
            )


            ->orderByDesc('updated_at')
            ->paginate(15)
            ->withQueryString();

        $directions = Direction::active()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $productsQuery = Product::active();

        if (!empty($filters['direction_id'])) {
            $productsQuery->where(
                'direction_id',
                $filters['direction_id']
            );
        }

        $products = $productsQuery
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $regions = Region::active()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $languages = Language::active()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('catalog.index', compact(
            'materials',
            'directions',
            'products',
            'regions',
            'languages',
            'filters'
        ));
    }

    /**
     * HTML-просмотр материала из каталога.
     */
    public function show(Request $request, Material $material)
    {
        Gate::authorize('view', $material);

        $user = $request->user();
        $isEditor = $user->isEditor();

        $variants = $material->variants()
            ->with([
                'region',
                'language',
                'publishedRevision.script',
                'publishedRevision.proposal',
                'latestRevision.script',
                'latestRevision.proposal',
            ]);

        if (!$isEditor) {
            $variants
                ->whereNotNull('published_revision_id')
                ->whereHas('publishedRevision', function (Builder $query) {
                    $query->where(
                        'status',
                        MaterialRevision::STATUS_PUBLISHED
                    );
                });
        }

        $material->load([
            'direction',
            'product',
        ]);

        $material->setRelation(
            'variants',
            $variants->orderBy('region_id')
                ->orderBy('language_id')
                ->get()
        );

        return view('catalog.show', compact(
            'material',
            'isEditor'
        ));
    }
}
