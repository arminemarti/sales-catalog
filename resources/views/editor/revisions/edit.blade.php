@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-5xl px-4 py-8">

    <div class="mb-6">
        <a href="{{ route('editor.materials.show', $revision->variant->material) }}"
           class="text-sm text-blue-600 hover:underline">
            ← Назад к материалу
        </a>

        <h1 class="mt-3 text-2xl font-bold text-gray-900">
            Редакция №{{ $revision->version }}
        </h1>

        <p class="mt-1 text-sm text-gray-600">
            {{ $revision->variant->material->direction->name ?? 'Без направления' }}
            @if($revision->variant->material->product)
                / {{ $revision->variant->material->product->name }}
            @endif
        </p>
    </div>

    @if(session('success'))
        <div class="mb-5 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-green-800">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-red-800">
            <p class="font-semibold">Проверьте введённые данные:</p>
            <ul class="mt-2 list-inside list-disc text-sm">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="mb-6 rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-gray-900">
                    {{ $revision->title }}
                </h2>

                <p class="mt-1 text-sm text-gray-500">
                    Регион: {{ $revision->variant->region->name ?? '—' }}
                    · Язык: {{ $revision->variant->language->name ?? '—' }}
                </p>
            </div>

            <span class="rounded-full px-3 py-1 text-sm
                {{ $revision->status === 'draft'
                    ? 'bg-amber-100 text-amber-800'
                    : ($revision->status === 'published'
                        ? 'bg-green-100 text-green-800'
                        : 'bg-gray-100 text-gray-700') }}">
                @switch($revision->status)
                    @case('draft') Черновик @break
                    @case('published') Опубликована @break
                    @case('archived') Архив @break
                    @default {{ $revision->status }}
                @endswitch
            </span>
        </div>

        @if($revision->description)
            <div class="mt-4 border-t border-gray-100 pt-4 text-sm text-gray-700">
                {{ $revision->description }}
            </div>
        @endif
    </div>

    @if($revision->variant->material->type === 'script')

        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <h2 class="text-lg font-semibold text-gray-900">
                Содержимое сценария
            </h2>

            @if($revision->status === 'draft')
                <form method="POST"
                      action="{{ route('editor.revisions.script.update', $revision) }}"
                      class="mt-5 space-y-5">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="stage" class="mb-1 block text-sm font-medium text-gray-700">
                            Этап
                        </label>
                        <input
                            id="stage"
                            name="stage"
                            type="text"
                            value="{{ old('stage', $revision->script->stage ?? '') }}"
                            maxlength="255"
                            class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        >
                    </div>

                    <div>
                        <label for="channel" class="mb-1 block text-sm font-medium text-gray-700">
                            Канал коммуникации
                        </label>
                        <input
                            id="channel"
                            name="channel"
                            type="text"
                            value="{{ old('channel', $revision->script->channel ?? '') }}"
                            maxlength="255"
                            class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        >
                    </div>

                    <div>
                        <label for="content" class="mb-1 block text-sm font-medium text-gray-700">
                            Текст сценария *
                        </label>
                        <textarea
                            id="content"
                            name="content"
                            rows="14"
                            required
                            class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        >{{ old('content', $revision->script->content ?? '') }}</textarea>
                    </div>

                    <div>
                        <label for="internal_notes" class="mb-1 block text-sm font-medium text-gray-700">
                            Внутренние заметки
                        </label>
                        <textarea
                            id="internal_notes"
                            name="internal_notes"
                            rows="4"
                            class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        >{{ old('internal_notes', $revision->script->internal_notes ?? '') }}</textarea>
                    </div>

                    <button type="submit"
                            class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
                        Сохранить сценарий
                    </button>
                </form>
            @else
                <div class="mt-5 space-y-4">
                    @if($revision->script)
                        <div>
                            <p class="text-sm font-medium text-gray-500">Этап</p>
                            <p class="mt-1 text-gray-900">{{ $revision->script->stage ?: '—' }}</p>
                        </div>

                        <div>
                            <p class="text-sm font-medium text-gray-500">Канал</p>
                            <p class="mt-1 text-gray-900">{{ $revision->script->channel ?: '—' }}</p>
                        </div>

                        <div>
                            <p class="text-sm font-medium text-gray-500">Текст сценария</p>
                            <div class="mt-2 whitespace-pre-wrap rounded-lg bg-gray-50 p-4 text-sm text-gray-800">{{ $revision->script->content }}</div>
                        </div>

                        @if($revision->script->internal_notes)
                            <div>
                                <p class="text-sm font-medium text-gray-500">Внутренние заметки</p>
                                <div class="mt-2 whitespace-pre-wrap rounded-lg bg-amber-50 p-4 text-sm text-gray-800">{{ $revision->script->internal_notes }}</div>
                            </div>
                        @endif
                    @else
                        <p class="text-sm text-gray-500">Сценарий ещё не сохранён.</p>
                    @endif
                </div>
            @endif
        </div>

    @elseif($revision->variant->material->type === 'proposal')

        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <h2 class="text-lg font-semibold text-gray-900">
                PDF коммерческого предложения
            </h2>

            @if($revision->proposal)
                <div class="mt-4 rounded-lg bg-gray-50 p-4">
                    <p class="font-medium text-gray-900">
                        {{ $revision->proposal->original_filename }}
                    </p>
                    <p class="mt-1 text-sm text-gray-500">
                        Размер:
                        {{ number_format($revision->proposal->file_size / 1024, 1) }} КБ
                    </p>

                    <a href="{{ route('revisions.proposal.download', $revision) }}"
                       class="mt-3 inline-block text-sm font-medium text-blue-600 hover:underline">
                        Скачать PDF
                    </a>
                </div>
            @else
                <p class="mt-3 text-sm text-gray-500">
                    PDF ещё не загружен.
                </p>
            @endif

            @if($revision->status === 'draft')
                <form method="POST"
                      action="{{ route('editor.revisions.proposal.upload', $revision) }}"
                      enctype="multipart/form-data"
                      class="mt-5 space-y-4">
                    @csrf

                    <div>
                        <label for="file" class="mb-1 block text-sm font-medium text-gray-700">
                            Выберите PDF-файл *
                        </label>
                        <input
                            id="file"
                            name="file"
                            type="file"
                            accept="application/pdf,.pdf"
                            required
                            class="block w-full text-sm text-gray-700"
                        >
                        <p class="mt-1 text-xs text-gray-500">
                            Только PDF. Максимальный размер — 25 МБ.
                        </p>
                    </div>

                    <button type="submit"
                            class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
                        Загрузить PDF
                    </button>
                </form>
            @endif
        </div>

    @endif

    @if($revision->status === 'draft')
        @php
            $hasContent = $revision->variant->material->type === 'script'
                ? $revision->script !== null
                    && trim((string) $revision->script->content) !== ''
                : $revision->proposal !== null;
        @endphp

        <div class="mt-6 rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <h2 class="text-lg font-semibold text-gray-900">
                Публикация
            </h2>

            <p class="mt-1 text-sm text-gray-600">
                После публикации эта редакция станет доступна пользователям каталога.
            </p>

            @if($hasContent)
                <form method="POST"
                      action="{{ route('editor.revisions.publish', $revision) }}"
                      class="mt-4"
                      onsubmit="return confirm('Опубликовать эту редакцию?');">
                    @csrf

                    <button type="submit"
                            class="rounded-lg bg-green-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-green-700">
                        Опубликовать редакцию
                    </button>
                </form>
            @else
                <p class="mt-3 text-sm text-amber-700">
                    Сначала сохраните сценарий или загрузите PDF.
                </p>
            @endif
        </div>
    @endif

</div>
@endsection
