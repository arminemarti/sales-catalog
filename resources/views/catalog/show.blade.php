@extends('layouts.app')

@section('title', $material->direction->name)
@section('page-title', 'Просмотр материала')

@section('content')
    <div class="space-y-6">

        {{-- Навигация --}}
        <div>
            <a href="{{ route('catalog.index') }}"
                class="inline-flex items-center gap-2 text-sm font-medium text-blue-600 transition hover:text-blue-800">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
                Вернуться в каталог
            </a>
        </div>

        {{-- Заголовок материала --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 bg-gradient-to-r from-blue-50 to-white p-6 sm:p-8">

                <div class="flex flex-wrap items-center gap-2">
                    @if($material->type === 'script')
                        <span class="rounded-lg bg-blue-100 px-3 py-1.5 text-xs font-semibold text-blue-700">
                            Скрипт
                        </span>
                    @else
                        <span class="rounded-lg bg-purple-100 px-3 py-1.5 text-xs font-semibold text-purple-700">
                            Коммерческое предложение
                        </span>
                    @endif

                    <span class="rounded-lg bg-white px-3 py-1.5 text-xs font-medium text-slate-600">
                        {{ $material->direction->name }}
                    </span>

                    @if($material->product)
                        <span class="rounded-lg bg-indigo-50 px-3 py-1.5 text-xs font-medium text-indigo-700">
                            {{ $material->product->name }}
                        </span>
                    @endif
                </div>

                <h1 class="mt-4 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                    {{ $material->direction->name }}
                </h1>

                <p class="mt-2 max-w-3xl text-sm leading-6 text-slate-600">
                    Просмотр доступных версий и региональных вариантов материала.
                </p>
            </div>

            <div class="grid grid-cols-1 divide-y divide-slate-100 sm:grid-cols-3 sm:divide-x sm:divide-y-0">
                <div class="p-5">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-400">
                        Тип материала
                    </p>
                    <p class="mt-2 font-semibold text-slate-800">
                        {{ $material->type === 'script' ? 'Скрипт' : 'Коммерческое предложение' }}
                    </p>
                </div>

                <div class="p-5">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-400">
                        Направление
                    </p>
                    <p class="mt-2 font-semibold text-slate-800">
                        {{ $material->direction->name }}
                    </p>
                </div>

                <div class="p-5">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-400">
                        Продукт
                    </p>
                    <p class="mt-2 font-semibold text-slate-800">
                        {{ $material->product?->name ?? 'Не указан' }}
                    </p>
                </div>
            </div>
        </section>

        {{-- Региональные варианты --}}
        <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-center">
            <div>
                <h2 class="text-lg font-bold text-slate-900">
                    Версии материала
                </h2>
                <p class="mt-1 text-sm text-slate-500">
                    Региональные и языковые варианты
                </p>
            </div>

            <span class="text-sm text-slate-500">
                Доступно вариантов: {{ $material->variants->count() }}
            </span>
        </div>

        @forelse($material->variants as $variant)

            @php
                $revision = $isEditor
                    ? $variant->latestRevision
                    : $variant->publishedRevision;
            @endphp

            @if($revision)

                <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

                    {{-- Заголовок варианта --}}
                    <div class="border-b border-slate-100 p-5 sm:p-6">
                        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-start">

                            <div>
                                <h3 class="text-xl font-bold text-slate-900">
                                    {{ $revision->title }}
                                </h3>

                                <div class="mt-3 flex flex-wrap gap-2">
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-medium text-slate-700">
                                        Регион: {{ $variant->region->name }}
                                    </span>

                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-medium text-slate-700">
                                        Язык: {{ $variant->language->name }}
                                        ({{ $variant->language->code }})
                                    </span>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-lg bg-blue-50 px-3 py-2 text-sm font-semibold text-blue-700">
                                    Версия {{ $revision->version }}
                                </span>

                                @if($revision->status === 'published')
                                    <span class="rounded-lg bg-green-50 px-3 py-2 text-xs font-semibold text-green-700">
                                        Опубликовано
                                    </span>
                                @elseif($revision->status === 'draft')
                                    <span class="rounded-lg bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-700">
                                        Черновик
                                    </span>
                                @else
                                    <span class="rounded-lg bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-600">
                                        Архив
                                    </span>
                                @endif
                            </div>

                        </div>

                        @if($revision->description)
                            <div class="mt-5 rounded-xl bg-slate-50 p-4">
                                <p class="mb-1 text-xs font-semibold uppercase tracking-wide text-slate-400">
                                    Описание
                                </p>

                                <p class="whitespace-pre-line text-sm leading-7 text-slate-700">
                                    {{ $revision->description }}
                                </p>
                            </div>
                        @endif
                    </div>

                    {{-- Содержимое скрипта --}}
                    @if($material->type === 'script' && $revision->script)

                        <div class="space-y-6 p-5 sm:p-6">

                            <div class="flex items-center gap-2">
                                <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-blue-100 text-blue-700">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                                        stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h12a2 2 0 002-2v-2M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3" />
                                    </svg>
                                </div>

                                <h4 class="font-semibold text-slate-900">
                                    Содержание скрипта
                                </h4>
                            </div>

                            {{-- Этап и канал --}}
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">

                                @if($revision->script->stage)
                                    <div class="rounded-xl border border-slate-200 p-4">
                                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">
                                            Этап
                                        </p>

                                        <p class="mt-2 text-sm font-medium text-slate-800">
                                            {{ $revision->script->stage }}
                                        </p>
                                    </div>
                                @endif

                                @if($revision->script->channel)
                                    <div class="rounded-xl border border-slate-200 p-4">
                                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">
                                            Канал коммуникации
                                        </p>

                                        <p class="mt-2 text-sm font-medium text-slate-800">
                                            {{ $revision->script->channel }}
                                        </p>
                                    </div>
                                @endif

                            </div>

                            {{-- Текст --}}
                            <div>
                                <div class="mb-3 flex items-center justify-between gap-3">
                                    <h4 class="text-sm font-semibold text-slate-700">
                                        Текст скрипта
                                    </h4>
                                </div>

                                <div class="overflow-x-auto rounded-xl border border-slate-200 bg-slate-50 p-5">
                                    <div class="whitespace-pre-wrap break-words text-sm leading-8 text-slate-800">
                                        {{ $revision->script->content }}
                                    </div>
                                </div>
                            </div>

                            {{-- Внутренние заметки --}}
                            @if($isEditor && $revision->script->internal_notes)
                                <div class="rounded-xl border border-amber-200 bg-amber-50 p-5">
                                    <div class="flex items-center gap-2">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-amber-700" fill="none"
                                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M12 9v3m0 4h.01M5.5 20h13a2 2 0 001.7-3l-6.5-11a2 2 0 00-3.4 0l-6.5 11a2 2 0 001.7 3z" />
                                        </svg>

                                        <h4 class="font-semibold text-amber-900">
                                            Внутренние заметки
                                        </h4>
                                    </div>

                                    <div class="mt-3 whitespace-pre-wrap break-words text-sm leading-7 text-amber-900">
                                        {{ $revision->script->internal_notes }}
                                    </div>

                                    <p class="mt-3 text-xs text-amber-700">
                                        Эти заметки видны только редакторам и администраторам.
                                    </p>
                                </div>
                            @endif

                        </div>
                    @endif

                    {{-- Коммерческое предложение --}}
                    @if($material->type === 'proposal' && $revision->proposal)

                        <div class="p-5 sm:p-6">
                            <div
                                class="flex flex-col justify-between gap-4 rounded-xl border border-purple-100 bg-purple-50 p-5 sm:flex-row sm:items-center">

                                <div class="flex items-center gap-4">
                                    <div
                                        class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-purple-100 text-purple-700">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-7 w-7" fill="none" viewBox="0 0 24 24"
                                            stroke="currentColor" stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M7 3h7l5 5v13H7a2 2 0 01-2-2V5a2 2 0 012-2z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M14 3v5h5M9 13h6M9 17h6" />
                                        </svg>
                                    </div>

                                    <div class="min-w-0">
                                        <h4 class="font-semibold text-slate-900">
                                            PDF-документ
                                        </h4>

                                        <p class="mt-1 break-all text-sm text-slate-600">
                                            {{ $revision->proposal->original_filename }}
                                        </p>
                                    </div>
                                </div>

                                <a href="{{ route('revisions.proposal.download', $revision) }}"
                                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-purple-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-purple-700 focus:outline-none focus:ring-4 focus:ring-purple-200">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                                        stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0l-4-4m4 4l4-4M5 19h14" />
                                    </svg>
                                    Скачать PDF
                                </a>

                            </div>
                        </div>
                    @endif

                </section>

            @endif

        @empty

            <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center">
                <h3 class="text-lg font-semibold text-slate-900">
                    Нет доступных вариантов
                </h3>

                <p class="mt-2 text-sm text-slate-500">
                    Для этого материала пока нет доступных региональных версий.
                </p>
            </div>

        @endforelse

        {{-- Возврат в каталог --}}
        <div class="flex justify-start border-t border-slate-200 pt-5">
            <a href="{{ route('catalog.index') }}"
                class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
                Вернуться в каталог
            </a>
        </div>

    </div>
@endsection