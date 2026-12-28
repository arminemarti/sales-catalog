<?php

namespace App\Http\Controllers;

use App\Http\Requests\Admin\StoreProductRequest;
use App\Http\Requests\Admin\UpdateProductRequest;
use App\Models\Direction;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $query = Product::query()
            ->with('direction')
            ->withCount('materials');

        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());

            $query->where(function ($builder) use ($search) {
                $builder
                    ->where('products.name', 'like', "%{$search}%")
                    ->orWhere('products.slug', 'like', "%{$search}%")
                    ->orWhereHas('direction', function ($directionQuery) use ($search) {
                        $directionQuery->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('direction_id')) {
            $query->where('direction_id', $request->integer('direction_id'));
        }

        if ($request->filled('status')) {
            $query->where(
                'is_active',
                $request->input('status') === 'active'
            );
        }

        $products = $query
            ->orderBy('direction_id')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $directions = Direction::query()
            ->orderBy('name')
            ->get();

        return view('admin.products.index', compact(
            'products',
            'directions'
        ));
    }

    public function create(): View
    {
        $directions = Direction::active()
            ->orderBy('name')
            ->get();

        return view('admin.products.create', compact('directions'));
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        Product::create($request->validated());

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'Продукт успешно создан.');
    }

    public function edit(Product $product): View
    {
        $directions = Direction::query()
            ->where(function ($query) use ($product) {
                $query->where('is_active', true)
                    ->orWhere('id', $product->direction_id);
            })
            ->orderBy('name')
            ->get();

        return view('admin.products.edit', compact(
            'product',
            'directions'
        ));
    }

    public function update(
        UpdateProductRequest $request,
        Product $product
    ): RedirectResponse {
        $product->update($request->validated());

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'Продукт успешно обновлён.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->update([
            'is_active' => false,
        ]);

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'Продукт деактивирован.');
    }
}