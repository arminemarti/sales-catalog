@csrf

<div>
    <label for="name" class="mb-1.5 block text-sm font-medium text-gray-700">Название *</label>
    <input id="name" type="text" name="name" value="{{ old('name', $region->name ?? '') }}"
           required maxlength="255"
           class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
    @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>

<div>
    <label for="code" class="mb-1.5 block text-sm font-medium text-gray-700">Код региона *</label>
    <input id="code" type="text" name="code" value="{{ old('code', $region->code ?? '') }}"
           required maxlength="20" pattern="[A-Za-z0-9_-]+"
           class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
    <p class="mt-1 text-xs text-gray-500">Например: AM, RU, US.</p>
    @error('code') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>

<div>
    <label for="sort_order" class="mb-1.5 block text-sm font-medium text-gray-700">Порядок сортировки</label>
    <input id="sort_order" type="number" name="sort_order" min="0" max="4294967295"
           value="{{ old('sort_order', $region->sort_order ?? 0) }}" required
           class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
    @error('sort_order') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>

<div>
    <label class="inline-flex items-center gap-2 text-sm font-medium text-gray-700">
        <input type="checkbox" name="is_active" value="1"
               @checked(old('is_active', $region->is_active ?? true))
               class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
        Активный регион
    </label>
    @error('is_active') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>

<div class="flex flex-wrap items-center gap-3 border-t border-gray-100 pt-5">
    <button type="submit" class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">Сохранить</button>
    <a href="{{ route('admin.regions.index') }}" class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">Отмена</a>
</div>
