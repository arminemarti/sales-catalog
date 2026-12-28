@extends('layouts.app')

@section('title', 'Продукты')
@section('page-title', 'Продукты каталога')

@section('content')
    <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Продукты каталога</h1>
            <p class="mt-1 text-sm text-gray-500">Управление продуктами и их принадлежностью к направлениям.</p>
        </div>
        <a href="{{ route('admin.products.create') }}"
           class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
            + Добавить продукт
        </a>
    </div>

    <div class="mb-6 rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
        <form method="GET" action="{{ route('admin.products.index') }}" class="flex flex-col gap-3 sm:flex-row">
            <input type="text" name="search" value="{{ request('search') }}"
                   placeholder="Название, slug или направление"
                   class="min-w-0 flex-1 rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">

            <select name="direction_id"
                    class="rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
                <option value="">Все направления</option>
                @foreach($directions as $direction)
                    <option value="{{ $direction->id }}" @selected((string) request('direction_id') === (string) $direction->id)>
                        {{ $direction->name }}
                    </option>
                @endforeach
            </select>

            <select name="status"
                    class="rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
                <option value="">Все статусы</option>
                <option value="active" @selected(request('status') === 'active')>Активные</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Неактивные</option>
            </select>

            <div class="flex gap-2">
                <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Найти</button>
                <a href="{{ route('admin.products.index') }}"
                   class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Сбросить</a>
            </div>
        </form>
    </div>

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                    <tr>
                        <th class="px-4 py-3">ID</th>
                        <th class="px-4 py-3">Продукт</th>
                        <th class="px-4 py-3">Slug</th>
                        <th class="px-4 py-3">Направление</th>
                        <th class="px-4 py-3">Порядок</th>
                        <th class="px-4 py-3">Материалы</th>
                        <th class="px-4 py-3">Статус</th>
                        <th class="px-4 py-3">Действия</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($products as $product)
                        <tr class="hover:bg-gray-50">
                            <td class="whitespace-nowrap px-4 py-3 text-gray-500">{{ $product->id }}</td>
                            <td class="whitespace-nowrap px-4 py-3 font-medium text-gray-900">{{ $product->name }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-gray-600">{{ $product->slug }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-gray-600">{{ $product->direction->name }}</td>
                            <td class="px-4 py-3 text-gray-600">{{ $product->sort_order }}</td>
                            <td class="px-4 py-3 text-gray-600">{{ $product->materials_count }}</td>
                            <td class="whitespace-nowrap px-4 py-3">
                                @if($product->is_active)
                                    <span class="rounded-full bg-green-50 px-2.5 py-1 text-xs font-medium text-green-700">Активен</span>
                                @else
                                    <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600">Неактивен</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <a href="{{ route('admin.products.edit', $product) }}" class="font-medium text-blue-600 hover:text-blue-800">Изменить</a>
                                @if($product->is_active)
                                    <form method="POST" action="{{ route('admin.products.destroy', $product) }}"
                                          class="ml-3 inline" onsubmit="return confirm('Деактивировать продукт?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="font-medium text-red-600 hover:text-red-800">Деактивировать</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-10 text-center text-gray-500">Продукты не найдены.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($products->hasPages())
            <div class="border-t border-gray-200 px-4 py-3">{{ $products->withQueryString()->links() }}</div>
        @endif
    </div>
@endsection
