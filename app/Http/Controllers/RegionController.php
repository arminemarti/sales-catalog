<?php

namespace App\Http\Controllers;

use App\Http\Requests\Admin\StoreRegionRequest;
use App\Http\Requests\Admin\UpdateRegionRequest;
use App\Models\Region;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RegionController extends Controller
{
    public function index(Request $request): View
    {
        $query = Region::query()
            ->withCount('materialVariants');

        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());

            $query->where(function ($builder) use ($search) {
                $builder
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where(
                'is_active',
                $request->input('status') === 'active'
            );
        }

        $regions = $query
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.regions.index', compact('regions'));
    }

    public function create(): View
    {
        return view('admin.regions.create');
    }

    public function store(StoreRegionRequest $request): RedirectResponse
    {
        Region::create($request->validated());

        return redirect()
            ->route('admin.regions.index')
            ->with('success', 'Регион успешно создан.');
    }

    public function edit(Region $region): View
    {
        return view('admin.regions.edit', compact('region'));
    }

    public function update(
        UpdateRegionRequest $request,
        Region $region
    ): RedirectResponse {
        $region->update($request->validated());

        return redirect()
            ->route('admin.regions.index')
            ->with('success', 'Регион успешно обновлён.');
    }

    public function destroy(Region $region): RedirectResponse
    {
        $region->update([
            'is_active' => false,
        ]);

        return redirect()
            ->route('admin.regions.index')
            ->with('success', 'Регион деактивирован.');
    }
}
