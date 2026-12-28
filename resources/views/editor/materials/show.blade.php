@extends('layouts.app')

@section('title', 'Материал')

@section('content')
    <div class="space-y-6">

        <div>
            <a href="{{ route('editor.materials.index') }}" class="text-sm font-medium text-blue-600 hover:underline">
                ← К списку материалов
            </a>

            <div class="mt-3 flex flex-col justify-between gap-4 sm:flex-row sm:items-start">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">
                        {{ $material->variants
        ->flatMap(fn($variant) => $variant->revisions)
        ->sortByDesc('version')
        ->first()?->title ?? 'Материал без названия' }}
                    </h1>

                    <p class="mt-2 text-sm text-gray-600">
                        {{ $material->direction->name ?? 'Без направления' }}
                        @if($material->product)
                            · {{ $material->product->name }}
                        @endif
                    </p>
                </div>

                <span class="inline-flex w-fit rounded-full px-3 py-1 text-sm font-medium
                        {{ $material->type === 'script'
        ? 'bg-blue-100 text-blue-800'
        : 'bg-purple-100 text-purple-800' }}">
                    {{ $material->type === 'script' ? 'Сценарий' : 'Коммерческое предложение' }}
                </span>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <p class="text-sm text-gray-500">Варианты</p>
                <p class="mt-1 text-2xl font-bold text-gray-900">
                    {{ $material->variants->count() }}
                </p>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <p class="text-sm text-gray-500">Опубликованные варианты</p>
                <p class="mt-1 text-2xl font-bold text-green-700">
                    {{ $material->variants->whereNotNull('published_revision_id')->count() }}
                </p>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <p class="text-sm text-gray-500">Автор материала</p>
                <p class="mt-1 font-semibold text-gray-900">
                    {{ $material->creator->name ?? '—' }}
                </p>
            </div>
        </div>

        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-xl font-semibold text-gray-900">Варианты материала</h2>
                <p class="mt-1 text-sm text-gray-500">
                    Каждый вариант имеет собственную историю редакций.
                </p>
            </div>
        </div>

        @forelse($material->variants as $variant)
            @php
                $publishedRevision = $variant->publishedRevision;
                $latestRevision = $variant->revisions->sortByDesc('version')->first();
            @endphp

            <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">

                <div
                    class="flex flex-col justify-between gap-3 border-b border-gray-100 bg-gray-50 p-5 sm:flex-row sm:items-center">
                    <div>
                        <h3 class="font-semibold text-gray-900">
                            {{ $variant->region->name ?? 'Регион не указан' }}
                            ·
                            {{ $variant->language->name ?? 'Язык не указан' }}
                        </h3>

                        <p class="mt-1 text-sm text-gray-500">
                            Вариант №{{ $variant->id }}
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        @if($publishedRevision)
                            <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-medium text-green-800">
                                Опубликован
                            </span>
                        @elseif($latestRevision?->status === 'draft')
                            <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-medium text-amber-800">
                                Есть черновик
                            </span>
                        @else
                            <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-700">
                                Не опубликован
                            </span>
                        @endif
                    </div>
                </div>

                <div class="space-y-4 p-5">

                    @if($publishedRevision)
                        <div class="rounded-lg border border-green-200 bg-green-50 p-4">
                            <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wide text-green-700">
                                        Текущая опубликованная редакция
                                    </p>
                                    <p class="mt-1 font-semibold text-gray-900">
                                        {{ $publishedRevision->title }}
                                    </p>
                                    <p class="mt-1 text-sm text-gray-600">
                                        Редакция №{{ $publishedRevision->version }}
                                    </p>
                                </div>

                            </div>

                            <form method="POST" action="{{ route('editor.variants.unpublish', $variant) }}" class="mt-4"
                                onsubmit="return confirm('Снять этот вариант с публикации?');">
                                @csrf

                                <button type="submit"
                                    class="rounded-lg border border-red-300 bg-white px-4 py-2 text-sm font-medium text-red-700 hover:bg-red-50">
                                    Снять с публикации
                                </button>
                            </form>
                        </div>
                    @endif

                    @if($latestRevision)
                            <div class="rounded-lg border border-gray-200 p-4">
                                <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                                    <div>
                                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">
                                            Последняя редакция
                                        </p>
                                        <p class="mt-1 font-medium text-gray-900">
                                            {{ $latestRevision->title }}
                                        </p>
                                        <p class="mt-1 text-sm text-gray-500">
                                            №{{ $latestRevision->version }}
                                            ·
                                            {{ $latestRevision->created_at?->format('d.m.Y H:i') }}
                                            ·
                                            {{ match ($latestRevision->status) {
                            'draft' => 'Черновик',
                            'published' => 'Опубликована',
                            'archived' => 'Архив',
                            default => $latestRevision->status
                        } }}
                                        </p>
                                    </div>

                                    @if($latestRevision->status === 'draft')
                                        <a href="{{ route('editor.revisions.edit', $latestRevision) }}"
                                            class="rounded-lg bg-blue-600 px-4 py-2 text-center text-sm font-medium text-white hover:bg-blue-700">
                                            Редактировать черновик
                                        </a>
                                    @endif
                                </div>
                                @if($material->type === 'script' && $latestRevision->script)
                                    <div class="mt-4 space-y-3 border-t border-gray-100 pt-4">

                                        <div>
                                            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">
                                                Содержимое сценария
                                            </p>

                                            <div class="mt-2 whitespace-pre-wrap rounded-lg bg-gray-50 p-4 text-sm leading-6 text-gray-800">
                                                {{ $latestRevision->script->content }}
                                            </div>
                                        </div>

                                        @if($latestRevision->script->stage)
                                            <div>
                                                <p class="text-xs font-semibold text-gray-500">Этап</p>
                                                <p class="mt-1 text-sm text-gray-800">
                                                    {{ $latestRevision->script->stage }}
                                                </p>
                                            </div>
                                        @endif

                                        @if($latestRevision->script->channel)
                                            <div>
                                                <p class="text-xs font-semibold text-gray-500">Канал</p>
                                                <p class="mt-1 text-sm text-gray-800">
                                                    {{ $latestRevision->script->channel }}
                                                </p>
                                            </div>
                                        @endif

                                        @if($latestRevision->script->internal_notes)
                                            <div>
                                                <p class="text-xs font-semibold text-gray-500">Внутренние заметки</p>
                                                <p class="mt-1 whitespace-pre-wrap text-sm text-gray-600">
                                                    {{ $latestRevision->script->internal_notes }}
                                                </p>
                                            </div>
                                        @endif

                                    </div>
                                @endif
                            </div>
                    @else
                        <p class="text-sm text-gray-500">
                            У этого варианта пока нет редакций.
                        </p>
                    @endif

                    <div class="flex flex-wrap gap-2 border-t border-gray-100 pt-4">
                        <a href="{{ route('editor.materials.history', [
                'material' => $material,
                'variant' => $variant
            ]) }}"
                            class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                            История редакций
                        </a>

                        <a href="{{ route('editor.revisions.create', $variant) }}"
                            class="rounded-lg border border-blue-300 px-4 py-2 text-sm font-medium text-blue-700 hover:bg-blue-50">
                            + Новая редакция
                        </a>
                    </div>
                </div>
            </section>
        @empty
            <div class="rounded-xl border border-gray-200 bg-white p-8 text-center">
                <p class="font-medium text-gray-900">У материала пока нет вариантов</p>
            </div>
        @endforelse

    </div>
@endsection