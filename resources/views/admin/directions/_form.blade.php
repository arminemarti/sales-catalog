@csrf

<div>
    <label for="name" class="mb-1.5 block text-sm font-medium text-gray-700">Название *</label>
    <input id="name" type="text" name="name" value="{{ old('name', $direction->name ?? '') }}"
           required maxlength="255"
           class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
    @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>

<div>
    <label for="slug" class="mb-1.5 block text-sm font-medium text-gray-700">Slug *</label>
    <input id="slug" type="text" name="slug" value="{{ old('slug', $direction->slug ?? '') }}"
           required maxlength="255" pattern="[A-Za-z0-9_-]+"
           class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
    @error('slug') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>

<div>
    <label for="description" class="mb-1.5 block text-sm font-medium text-gray-700">Описание</label>
    <textarea id="description" name="description" rows="4" maxlength="10000"
              class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">{{ old('description', $direction->description ?? '') }}</textarea>
    @error('description') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>

<div>
    <label for="sort_order" class="mb-1.5 block text-sm font-medium text-gray-700">Порядок сортировки</label>
    <input id="sort_order" type="number" name="sort_order" min="0" max="4294967295"
           value="{{ old('sort_order', $direction->sort_order ?? 0) }}" required
           class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
    @error('sort_order') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>

<div>
    <label class="inline-flex items-center gap-2 text-sm font-medium text-gray-700">
        <input type="checkbox" name="is_active" value="1"
               @checked(old('is_active', $direction->is_active ?? true))
               class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
        Активное направление
    </label>
    @error('is_active') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>

<div class="flex flex-wrap items-center gap-3 border-t border-gray-100 pt-5">
    <button type="submit"
            class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
        Сохранить
    </button>
    <a href="{{ route('admin.directions.index') }}"
       class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">
        Отмена
    </a>
</div>
