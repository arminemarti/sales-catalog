@extends('layouts.app')

@section('title', 'Создание материала')

@section('content')
<div class="mx-auto max-w-4xl space-y-6">

    <div>
        <a href="{{ route('editor.materials.index') }}"
           class="text-sm font-medium text-blue-600 hover:underline">
            ← К списку материалов
        </a>

        <h1 class="mt-3 text-2xl font-bold text-gray-900">
            Создание материала
        </h1>

        <p class="mt-1 text-sm text-gray-500">
            Заполните информацию о материале и создайте первый черновик.
        </p>
    </div>

    <form method="POST" action="{{ route('editor.materials.store') }}"
          class="space-y-6 rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
        @csrf

        <section class="space-y-4">
            <h2 class="border-b border-gray-100 pb-3 text-lg font-semibold text-gray-900">
                Основная информация
            </h2>

            <div>
                <label for="direction_id" class="mb-1 block text-sm font-medium text-gray-700">
                    Направление *
                </label>
                <select id="direction_id" name="direction_id" required
                        class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="">Выберите направление</option>
                    @foreach($directions as $direction)
                        <option value="{{ $direction->id }}"
                            @selected((string) old('direction_id') === (string) $direction->id)>
                            {{ $direction->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="product_id" class="mb-1 block text-sm font-medium text-gray-700">
                    Продукт
                </label>
                <select id="product_id" name="product_id"
                        class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="">Без привязки к продукту</option>
                    @foreach($products as $product)
                        <option value="{{ $product->id }}"
                            data-direction="{{ $product->direction_id }}"
                            @selected((string) old('product_id') === (string) $product->id)>
                            {{ $product->name }}
                        </option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-gray-500">
                    Выберите продукт, относящийся к указанному направлению.
                </p>
            </div>

            <div>
                <label for="type" class="mb-1 block text-sm font-medium text-gray-700">
                    Тип материала *
                </label>
                <select id="type" name="type" required
                        class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="">Выберите тип</option>
                    <option value="script" @selected(old('type') === 'script')>
                        Сценарий
                    </option>
                    <option value="proposal" @selected(old('type') === 'proposal')>
                        Коммерческое предложение (PDF)
                    </option>
                </select>
            </div>

            <div>
                <label for="title" class="mb-1 block text-sm font-medium text-gray-700">
                    Название первой редакции *
                </label>
                <input id="title" name="title" type="text" maxlength="255"
                       value="{{ old('title') }}" required
                       placeholder="Например: Первичный контакт с клиентом"
                       class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
            </div>

            <div>
                <label for="description" class="mb-1 block text-sm font-medium text-gray-700">
                    Описание
                </label>
                <textarea id="description" name="description" rows="4"
                          maxlength="10000"
                          placeholder="Краткое описание материала или изменений"
                          class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">{{ old('description') }}</textarea>
            </div>
        </section>

        <section class="space-y-4">
            <h2 class="border-b border-gray-100 pb-3 text-lg font-semibold text-gray-900">
                Регион и язык
            </h2>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label for="region_id" class="mb-1 block text-sm font-medium text-gray-700">
                        Регион *
                    </label>
                    <select id="region_id" name="region_id" required
                            class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="">Выберите регион</option>
                        @foreach($regions as $region)
                            <option value="{{ $region->id }}"
                                @selected((string) old('region_id') === (string) $region->id)>
                                {{ $region->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="language_id" class="mb-1 block text-sm font-medium text-gray-700">
                        Язык *
                    </label>
                    <select id="language_id" name="language_id" required
                            class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="">Выберите язык</option>
                        @foreach($languages as $language)
                            <option value="{{ $language->id }}"
                                @selected((string) old('language_id') === (string) $language->id)>
                                {{ $language->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </section>

        <div class="flex flex-wrap gap-3 border-t border-gray-100 pt-5">
            <button type="submit"
                    class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
                Создать материал и черновик
            </button>

            <a href="{{ route('editor.materials.index') }}"
               class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                Отмена
            </a>
        </div>
    </form>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const directionSelect = document.getElementById('direction_id');
    const productSelect = document.getElementById('product_id');

    function filterProducts() {
        const directionId = directionSelect.value;

        Array.from(productSelect.options).forEach(function (option) {
            if (!option.value) {
                option.hidden = false;
                return;
            }

            option.hidden = directionId !== '' &&
                option.dataset.direction !== directionId;
        });

        const selectedOption = productSelect.selectedOptions[0];

        if (selectedOption && selectedOption.value && selectedOption.hidden) {
            productSelect.value = '';
        }
    }

    directionSelect.addEventListener('change', filterProducts);
    filterProducts();
});
</script>
@endpush
@endsection
