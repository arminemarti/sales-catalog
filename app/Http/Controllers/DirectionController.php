<?php

namespace App\Http\Controllers;

use App\Http\Requests\Admin\StoreDirectionRequest;
use App\Http\Requests\Admin\UpdateDirectionRequest;
use App\Models\Direction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DirectionController extends Controller
{
    public function index(Request $request): View
    {
        $query = Direction::query()
            ->withCount(['products', 'materials']);

        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());

            $query->where(function ($builder) use ($search) {
                $builder
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where(
                'is_active',
                $request->input('status') === 'active'
            );
        }

        $directions = $query
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.directions.index', compact('directions'));
    }

    public function create(): View
    {
        return view('admin.directions.create');
    }

    public function store(
        StoreDirectionRequest $request
    ): RedirectResponse {
        Direction::create($request->validated());

        return redirect()
            ->route('admin.directions.index')
            ->with('success', 'Направление успешно создано.');
    }

    public function edit(Direction $direction): View
    {
        return view('admin.directions.edit', compact('direction'));
    }

    public function update(
        UpdateDirectionRequest $request,
        Direction $direction
    ): RedirectResponse {
        $direction->update($request->validated());

        return redirect()
            ->route('admin.directions.index')
            ->with('success', 'Направление успешно обновлено.');
    }

    public function destroy(Direction $direction): RedirectResponse
    {
        $direction->update([
            'is_active' => false,
        ]);

        return redirect()
            ->route('admin.directions.index')
            ->with('success', 'Направление деактивировано.');
    }
}