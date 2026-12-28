
@extends('layouts.app')

@section('title', 'Каталог материалов')
@section('page-title', 'Каталог материалов')

@section('content')
    <div class="space-y-6">

        {{-- Заголовок страницы --}}
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <div class="flex items-center gap-2">
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-100 text-blue-700">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none"
                             viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M4 5.5A2.5 2.5 0 016.5 3H20v16H6.5A2.5 2.5 0 014 16.5v-11z"/>
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M4 16.5A2.5 2.5 0 016.5 14H20M8 7h8M8 10h5"/>
                        </svg>
                    </div>

                    <div>
                        <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                            Каталог материалов
                        </h1>

                        <p class="mt-1 text-sm text-slate-500">
                            Скрипты и коммерческие предложения
                        </p>
                    </div>
                </div>
            </div>

            @if(auth()->user()->isEditor())
                <a href="{{ route('dashboard') }}"
                   class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none"
                         viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M3 3h7v7H3zM14 3h7v7h-7zM14 14h7v7h-7zM3 14h7v7H3z"/>
                    </svg>
                    Панель управления
                </a>
            @endif
        </div>

        {{-- Панель фильтров --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 sm:px-6">
                <div>
                    <h2 class="font-semibold text-slate-900">
                        Поиск и фильтры
                    </h2>
                    <p class="mt-0.5 text-xs text-slate-500">
                        Уточните параметры для поиска нужного материала
                    </p>
                </div>

                <span class="hidden rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-medium text-slate-600 sm:inline-flex">
                    {{ $materials->total() }} материалов
                </span>
            </div>

            <form method="GET" action="{{ route('catalog.index') }}" class="p-5 sm:p-6">

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">

                    {{-- Поиск --}}
                    <div class="sm:col-span-2 xl:col-span-3">
                        <label for="q" class="mb-1.5 block text-sm font-medium text-slate-700">
                            Поиск по названию
                        </label>

                        <div class="relative">
                            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none"
                                     viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <circle cx="10.5" cy="10.5" r="6.5"/>
                                    <path stroke-linecap="round" d="m16 16 5 5"/>
                                </svg>
                            </div>

                            <input
                                type="search"
                                name="q"
                                id="q"
                                value="{{ $filters['q'] ?? '' }}"
                                placeholder="Например: консультация, продажа, продукт..."
                                class="block w-full rounded-xl border border-slate-300 bg-white py-3 pl-11 pr-4 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-4 focus:ring-blue-100"
                            >
                        </div>
                    </div>

                    {{-- Направление --}}
                    <div>
                        <label for="direction_id" class="mb-1.5 block text-sm font-medium text-slate-700">
                            Направление
                        </label>

                        <select
                            name="direction_id"
                            id="direction_id"
                            class="block w-full rounded-xl border border-slate-300 bg-white px-3 py-3 text-sm text-slate-700 outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-100"
                        >
                            <option value="">Все направления</option>

                            @foreach($directions as $direction)
                                <option value="{{ $direction->id }}"
                                    @selected(($filters['direction_id'] ?? '') == $direction->id)>
                                    {{ $direction->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Продукт --}}
                    <div>
                        <label for="product_id" class="mb-1.5 block text-sm font-medium text-slate-700">
                            Продукт
                        </label>

                        <select
                            name="product_id"
                            id="product_id"
                            class="block w-full rounded-xl border border-slate-300 bg-white px-3 py-3 text-sm text-slate-700 outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-100"
                        >
                            <option value="">Все продукты</option>

                            @foreach($products as $product)
                                <option value="{{ $product->id }}"
                                    @selected(($filters['product_id'] ?? '') == $product->id)>
                                    {{ $product->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Регион --}}
                    <div>
                        <label for="region_id" class="mb-1.5 block text-sm font-medium text-slate-700">
                            Регион
                        </label>

                        <select
                            name="region_id"
                            id="region_id"
                            class="block w-full rounded-xl border border-slate-300 bg-white px-3 py-3 text-sm text-slate-700 outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-100"
                        >
                            <option value="">Все регионы</option>

                            @foreach($regions as $region)
                                <option value="{{ $region->id }}"
                                    @selected(($filters['region_id'] ?? '') == $region->id)>
                                    {{ $region->name }} ({{ $region->code }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Язык --}}
                    <div>
                        <label for="language_id" class="mb-1.5 block text-sm font-medium text-slate-700">
                            Язык
                        </label>

                        <select
                            name="language_id"
                            id="language_id"
                            class="block w-full rounded-xl border border-slate-300 bg-white px-3 py-3 text-sm text-slate-700 outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-100"
                        >
                            <option value="">Все языки</option>

                            @foreach($languages as $language)
                                <option value="{{ $language->id }}"
                                    @selected(($filters['language_id'] ?? '') == $language->id)>
                                    {{ $language->name }} ({{ $language->code }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Тип --}}
                    <div>
                        <label for="type" class="mb-1.5 block text-sm font-medium text-slate-700">
                            Тип материала
                        </label>

                        <select
                            name="type"
                            id="type"
                            class="block w-full rounded-xl border border-slate-300 bg-white px-3 py-3 text-sm text-slate-700 outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-100"
                        >
                            <option value="">Все типы</option>

                            <option value="script" @selected(($filters['type'] ?? '') === 'script')>
                                Скрипт
                            </option>

                            <option value="proposal" @selected(($filters['type'] ?? '') === 'proposal')>
                                Коммерческое предложение
                            </option>
                        </select>
                    </div>

                </div>

                {{-- Кнопки --}}
                <div class="mt-5 flex flex-col gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:items-center">

                    <button
                        type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-6 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-200"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none"
                             viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <circle cx="10.5" cy="10.5" r="6.5"/>
                            <path stroke-linecap="round" d="m16 16 5 5"/>
                        </svg>
                        Найти материалы
                    </button>

                    <a
                        href="{{ route('catalog.index') }}"
                        class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-6 py-3 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                    >
                        Сбросить фильтры
                    </a>

                </div>
            </form>
        </section>

        {{-- Заголовок результатов --}}
        <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-center">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">
                    Результаты поиска
                </h2>

                <p class="mt-0.5 text-sm text-slate-500">
                    @if($materials->total() > 0)
                        Показано {{ $materials->firstItem() }}–{{ $materials->lastItem() }}
                        из {{ $materials->total() }} материалов
                    @else
                        По вашему запросу ничего не найдено
                    @endif
                </p>
            </div>

            <div class="flex items-center gap-2 text-xs text-slate-500">
                <span class="h-2 w-2 rounded-full bg-green-500"></span>
                Актуальные материалы
            </div>
        </div>

        {{-- Карточки материалов --}}
        <div class="grid grid-cols-1 gap-4">

            @forelse($materials as $material)

                <article class="group overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:border-blue-200 hover:shadow-md">

                    <div class="p-5 sm:p-6">

                        <div class="flex flex-col justify-between gap-5 lg:flex-row">

                            <div class="min-w-0 flex-1">

                                {{-- Тип и категории --}}
                                <div class="mb-3 flex flex-wrap items-center gap-2">

                                    @if($material->type === 'script')
                                        <span class="inline-flex items-center gap-1.5 rounded-lg bg-blue-50 px-2.5 py-1.5 text-xs font-semibold text-blue-700">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5"
                                                 fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                      d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h12a2 2 0 002-2v-2M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m-8 4h6m-6 4h6"/>
                                            </svg>
                                            Скрипт
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 rounded-lg bg-purple-50 px-2.5 py-1.5 text-xs font-semibold text-purple-700">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5"
                                                 fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                      d="M7 3h7l5 5v13H7a2 2 0 01-2-2V5a2 2 0 012-2z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                      d="M14 3v5h5M9 13h6M9 17h6"/>
                                            </svg>
                                            Коммерческое предложение
                                        </span>
                                    @endif

                                    <span class="rounded-lg bg-slate-100 px-2.5 py-1.5 text-xs font-medium text-slate-600">
                                        {{ $material->direction->name }}
                                    </span>

                                    @if($material->product)
                                        <span class="rounded-lg bg-indigo-50 px-2.5 py-1.5 text-xs font-medium text-indigo-700">
                                            {{ $material->product->name }}
                                        </span>
                                    @endif
                                </div>

                                {{-- Названия и варианты --}}
                                <div class="space-y-4">

                                    @foreach($material->variants as $variant)

                                        @php
                                            $revision = auth()->user()->isEditor()
                                                ? $variant->latestRevision
                                                : $variant->publishedRevision;
                                        @endphp

                                        @if($revision)
                                            <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-4">

                                                <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-start">

                                                    <div class="min-w-0">
                                                        <h3 class="font-semibold text-slate-900">
                                                            {{ $revision->title }}
                                                        </h3>

                                                        @if($revision->description)
                                                            <p class="mt-1.5 text-sm leading-6 text-slate-600">
                                                                {{ Str::limit($revision->description, 200) }}
                                                            </p>
                                                        @endif
                                                    </div>

                                                    {{-- Статус --}}
                                                    <div class="shrink-0">
                                                        @if($revision->status === 'published')
                                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-green-50 px-2.5 py-1 text-xs font-medium text-green-700">
                                                                <span class="h-1.5 w-1.5 rounded-full bg-green-500"></span>
                                                                Опубликовано
                                                            </span>
                                                        @elseif($revision->status === 'draft')
                                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-700">
                                                                <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                                                Черновик
                                                            </span>
                                                        @else
                                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-200 px-2.5 py-1 text-xs font-medium text-slate-600">
                                                                Архив
                                                            </span>
                                                        @endif
                                                    </div>

                                                </div>

                                                {{-- Метаданные --}}
                                                <div class="mt-3 flex flex-wrap gap-x-5 gap-y-2 border-t border-slate-200/70 pt-3 text-xs text-slate-500">

                                                    <span class="inline-flex items-center gap-1.5">
                                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5"
                                                             fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                  d="M12 21s8-4.5 8-11a8 8 0 10-16 0c0 6.5 8 11 8 11z"/>
                                                            <circle cx="12" cy="10" r="2.5"/>
                                                        </svg>
                                                        {{ $variant->region->name }}
                                                    </span>

                                                    <span class="inline-flex items-center gap-1.5">
                                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5"
                                                             fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                  d="M4 5h16M4 19h16M7 5c0 7 10 7 10 14M17 5C17 12 7 12 7 19"/>
                                                        </svg>
                                                        {{ $variant->language->name }}
                                                        ({{ $variant->language->code }})
                                                    </span>

                                                    <span class="inline-flex items-center gap-1.5">
                                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5"
                                                             fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                  d="M7 4h10M7 8h10M7 12h6M7 16h6M5 3h14a1 1 0 011 1v16a1 1 0 01-1 1H5a1 1 0 01-1-1V4a1 1 0 011-1z"/>
                                                        </svg>
                                                        Версия {{ $revision->version }}
                                                    </span>

                                                </div>
                                            </div>
                                        @endif

                                    @endforeach

                                </div>
                            </div>

                            {{-- Кнопка открытия --}}
                            <div class="flex shrink-0 items-end lg:items-center">
                                <a
                                    href="{{ route('catalog.show', $material) }}"
                                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-200 sm:w-auto"
                                >
                                    Открыть материал

                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4"
                                         fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                              d="M5 12h14m-6-6 6 6-6 6"/>
                                    </svg>
                                </a>
                            </div>

                        </div>
                    </div>

                </article>

            @empty

                {{-- Пустой результат --}}
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center">

                    <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8"
                             fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                            <circle cx="10.5" cy="10.5" r="6.5"/>
                            <path stroke-linecap="round" d="m16 16 5 5"/>
                            <path stroke-linecap="round" d="M8 10.5h5"/>
                        </svg>
                    </div>

                    <h3 class="mt-5 text-lg font-semibold text-slate-900">
                        Материалы не найдены
                    </h3>

                    <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-500">
                        По заданным параметрам поиска нет доступных материалов.
                        Попробуйте изменить фильтры или сбросить их.
                    </p>

                    <a
                        href="{{ route('catalog.index') }}"
                        class="mt-6 inline-flex items-center justify-center rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700"
                    >
                        Сбросить фильтры
                    </a>

                </div>

            @endforelse

        </div>

        {{-- Пагинация --}}
        @if($materials->hasPages())
            <div class="rounded-2xl border border-slate-200 bg-white px-4 py-4 shadow-sm sm:px-6">
                {{ $materials->links() }}
            </div>
        @endif

    </div>
@endsection
