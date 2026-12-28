@extends('layouts.app')

@section('title', 'Материалы редактора')

@section('content')
<div class="space-y-6">

    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Материалы</h1>
            <p class="mt-1 text-sm text-gray-500">
                Управление сценариями и коммерческими предложениями.
            </p>
        </div>

        <a href="{{ route('editor.materials.create') }}"
           class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
            + Создать материал
        </a>
    </div>

    <form method="GET" action="{{ route('editor.materials.index') }}"
          class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">

            <div>
                <label for="search" class="mb-1 block text-sm font-medium text-gray-700">
                    Поиск
                </label>
                <input id="search" name="search" type="text"
                       value="{{ request('search') }}"
                       placeholder="Название, направление, продукт"
                       class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
            </div>

            <div>
                <label for="direction_id" class="mb-1 block text-sm font-medium text-gray-700">
                    Направление
                </label>
                <select id="direction_id" name="direction_id"
                        class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="">Все направления</option>
                    @foreach($directions as $direction)
                        <option value="{{ $direction->id }}"
                            @selected((string) request('direction_id') === (string) $direction->id)>
                            {{ $direction->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="type" class="mb-1 block text-sm font-medium text-gray-700">
                    Тип материала
                </label>
                <select id="type" name="type"
                        class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="">Все типы</option>
                    <option value="script" @selected(request('type') === 'script')>
                        Сценарий
                    </option>
                    <option value="proposal" @selected(request('type') === 'proposal')>
                        Коммерческое предложение
                    </option>
                </select>
            </div>

            <div>
                <label for="status" class="mb-1 block text-sm font-medium text-gray-700">
                    Статус
                </label>
                <select id="status" name="status"
                        class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="">Все статусы</option>
                    <option value="published" @selected(request('status') === 'published')>
                        Опубликованные
                    </option>
                    <option value="draft" @selected(request('status') === 'draft')>
                        С черновиками
                    </option>
                </select>
            </div>
        </div>

        <div class="mt-4 flex flex-wrap gap-2">
            <button type="submit"
                    class="rounded-lg bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700">
                Применить фильтры
            </button>

            <a href="{{ route('editor.materials.index') }}"
               class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                Сбросить
            </a>
        </div>
    </form>

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        @if($materials->isEmpty())
            <div class="px-6 py-12 text-center">
                <p class="font-medium text-gray-900">Материалы не найдены</p>
                <p class="mt-1 text-sm text-gray-500">
                    Измените параметры поиска или создайте новый материал.
                </p>
            </div>
        @else
            <div class="divide-y divide-gray-100">
                @foreach($materials as $material)
                    @php
                        $latestRevision = $material->variants
                            ->flatMap(fn ($variant) => $variant->revisions ?? collect())
                            ->sortByDesc('version')
                            ->first();

                        $hasPublished = $material->variants->contains(
                            fn ($variant) => $variant->published_revision_id !== null
                        );

                        $hasDraft = $material->variants->contains(
                            fn ($variant) => $variant->latestRevision?->status === 'draft'
                        );
                    @endphp

                    <article class="p-5 transition hover:bg-gray-50">
                        <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-center">

                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-base font-semibold text-gray-900">
                                        {{ $latestRevision?->title ?? 'Без названия' }}
                                    </h2>

                                    <span class="rounded-full px-2.5 py-1 text-xs font-medium
                                        {{ $material->type === 'script'
                                            ? 'bg-blue-100 text-blue-800'
                                            : 'bg-purple-100 text-purple-800' }}">
                                        {{ $material->type === 'script' ? 'Сценарий' : 'Коммерческое предложение' }}
                                    </span>

                                    @if($hasPublished)
                                        <span class="rounded-full bg-green-100 px-2.5 py-1 text-xs font-medium text-green-800">
                                            Есть публикация
                                        </span>
                                    @elseif($hasDraft)
                                        <span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-medium text-amber-800">
                                            Черновик
                                        </span>
                                    @else
                                        <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-700">
                                            Не опубликован
                                        </span>
                                    @endif
                                </div>

                                <p class="mt-2 text-sm text-gray-600">
                                    {{ $material->direction->name ?? 'Без направления' }}
                                    @if($material->product)
                                        · {{ $material->product->name }}
                                    @endif
                                </p>

                                <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs text-gray-500">
                                    <span>Вариантов: {{ $material->variants_count }}</span>
                                    <span>Автор: {{ $material->creator->name ?? '—' }}</span>
                                    <span>Создан: {{ $material->created_at?->format('d.m.Y') }}</span>
                                </div>

                                @if($material->variants->isNotEmpty())
                                    <div class="mt-3 flex flex-wrap gap-2">
                                        @foreach($material->variants as $variant)
                                            <span class="rounded-md bg-gray-100 px-2 py-1 text-xs text-gray-600">
                                                {{ $variant->region->name ?? 'Регион не указан' }}
                                                /
                                                {{ $variant->language->name ?? 'Язык не указан' }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>

                            <div class="flex shrink-0 flex-wrap gap-2">
                                <a href="{{ route('editor.materials.show', $material) }}"
                                   class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-white">
                                    Открыть
                                </a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="border-t border-gray-200 px-5 py-4">
                {{ $materials->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
