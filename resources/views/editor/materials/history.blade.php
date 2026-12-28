@extends('layouts.app')

@section('title', 'История редакций')

@section('content')
<div class="space-y-6">

    <div>
        <a href="{{ route('editor.materials.show', $material) }}"
           class="text-sm font-medium text-blue-600 hover:underline">
            ← Назад к материалу
        </a>

        <h1 class="mt-3 text-2xl font-bold text-gray-900">
            История редакций
        </h1>

        <p class="mt-2 text-sm text-gray-600">
            {{ $material->direction->name ?? 'Без направления' }}
            @if($material->product)
                · {{ $material->product->name }}
            @endif
        </p>

        <p class="mt-1 text-sm text-gray-500">
            Регион: {{ $variant->region->name ?? '—' }}
            · Язык: {{ $variant->language->name ?? '—' }}
        </p>
    </div>

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">

        @if($variant->revisions->isEmpty())
            <div class="p-8 text-center text-sm text-gray-500">
                История редакций пока пуста.
            </div>
        @else
            <div class="divide-y divide-gray-100">
                @foreach($variant->revisions as $revision)
                    <article class="p-5">
                        <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-start">

                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="font-semibold text-gray-900">
                                        {{ $revision->title }}
                                    </h2>

                                    <span class="rounded-full px-2.5 py-1 text-xs font-medium
                                        {{ $revision->status === 'draft'
                                            ? 'bg-amber-100 text-amber-800'
                                            : ($revision->status === 'published'
                                                ? 'bg-green-100 text-green-800'
                                                : 'bg-gray-100 text-gray-700') }}">
                                        {{ match($revision->status) {
                                            'draft' => 'Черновик',
                                            'published' => 'Опубликована',
                                            'archived' => 'Архив',
                                            default => $revision->status
                                        } }}
                                    </span>
                                </div>

                                <p class="mt-1 text-sm text-gray-500">
                                    Редакция №{{ $revision->version }}
                                    ·
                                    {{ $revision->created_at?->format('d.m.Y H:i') }}
                                </p>

                                <p class="mt-1 text-xs text-gray-500">
                                    Автор: {{ $revision->creator->name ?? '—' }}
                                </p>

                                @if($revision->description)
                                    <p class="mt-3 whitespace-pre-wrap text-sm text-gray-700">
                                        {{ $revision->description }}
                                    </p>
                                @endif

                                @if($revision->script)
                                    <div class="mt-3 rounded-lg bg-gray-50 p-3">
                                        <p class="text-xs font-semibold text-gray-500">
                                            Содержимое сценария
                                        </p>
                                        <p class="mt-1 line-clamp-4 whitespace-pre-wrap text-sm text-gray-700">{{ $revision->script->content }}</p>
                                    </div>
                                @endif

                                @if($revision->proposal)
                                    <div class="mt-3 rounded-lg bg-gray-50 p-3">
                                        <p class="text-sm font-medium text-gray-800">
                                            PDF: {{ $revision->proposal->original_filename }}
                                        </p>
                                        <a href="{{ route('revisions.proposal.download', $revision) }}"
                                           class="mt-1 inline-block text-sm font-medium text-blue-600 hover:underline">
                                            Скачать PDF
                                        </a>
                                    </div>
                                @endif
                            </div>

                            @if($revision->status === 'draft')
                                <a href="{{ route('editor.revisions.edit', $revision) }}"
                                   class="shrink-0 rounded-lg bg-blue-600 px-4 py-2 text-center text-sm font-medium text-white hover:bg-blue-700">
                                    Редактировать
                                </a>
                            @endif

                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>

</div>
@endsection
