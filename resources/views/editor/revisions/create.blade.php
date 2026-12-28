@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-3xl px-4 py-8">

    <a href="{{ route('editor.materials.show', $variant->material) }}"
       class="text-sm text-blue-600 hover:underline">
        ← Назад к материалу
    </a>

    <h1 class="mt-3 text-2xl font-bold text-gray-900">
        Создание новой редакции
    </h1>

    <div class="mt-5 rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
        <h2 class="font-semibold text-gray-900">
            {{ $variant->material->direction->name ?? 'Материал' }}
            @if($variant->material->product)
                / {{ $variant->material->product->name }}
            @endif
        </h2>

        <p class="mt-2 text-sm text-gray-600">
            Тип:
            {{ $variant->material->type === 'script' ? 'Сценарий' : 'Коммерческое предложение' }}
        </p>

        <p class="mt-1 text-sm text-gray-600">
            Регион: {{ $variant->region->name ?? '—' }}
            · Язык: {{ $variant->language->name ?? '—' }}
        </p>
    </div>

    @if($errors->any())
        <div class="mt-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-red-800">
            <ul class="list-inside list-disc text-sm">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST"
          action="{{ route('editor.revisions.store', $variant) }}"
          class="mt-6 space-y-5 rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
        @csrf

        <div>
            <label for="title" class="mb-1 block text-sm font-medium text-gray-700">
                Название редакции *
            </label>
            <input
                id="title"
                name="title"
                type="text"
                value="{{ old('title') }}"
                maxlength="255"
                required
                class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
            >
        </div>

        <div>
            <label for="description" class="mb-1 block text-sm font-medium text-gray-700">
                Описание изменений
            </label>
            <textarea
                id="description"
                name="description"
                rows="5"
                class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
            >{{ old('description') }}</textarea>
        </div>

        <div class="flex flex-wrap gap-3">
            <button type="submit"
                    class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
                Создать черновик
            </button>

            <a href="{{ route('editor.materials.show', $variant->material) }}"
               class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                Отмена
            </a>
        </div>
    </form>

</div>
@endsection
