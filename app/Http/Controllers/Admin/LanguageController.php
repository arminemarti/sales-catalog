<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreLanguageRequest;
use App\Http\Requests\Admin\UpdateLanguageRequest;
use App\Models\Language;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LanguageController extends Controller
{
    public function index(Request $request): View
    {
        $query = Language::query()
            ->withCount('materialVariants');

        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        if ($request->input('status') === 'active') {
            $query->where('is_active', true);
        } elseif ($request->input('status') === 'inactive') {
            $query->where('is_active', false);
        }

        $languages = $query
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.languages.index', compact('languages'));
    }

    public function create(): View
    {
        return view('admin.languages.create');
    }

    public function store(StoreLanguageRequest $request): RedirectResponse
    {
        Language::create($request->validated());

        return redirect()
            ->route('admin.languages.index')
            ->with('success', 'Язык успешно создан.');
    }

    public function edit(Language $language): View
    {
        return view('admin.languages.edit', compact('language'));
    }

    public function update(
        UpdateLanguageRequest $request,
        Language $language
    ): RedirectResponse {
        $language->update($request->validated());

        return redirect()
            ->route('admin.languages.index')
            ->with('success', 'Язык успешно обновлён.');
    }

    public function destroy(Language $language): RedirectResponse
    {
        $language->update(['is_active' => false]);

        return redirect()
            ->route('admin.languages.index')
            ->with('success', 'Язык деактивирован.');
    }
}
