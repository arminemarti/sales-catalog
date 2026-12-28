@extends('layouts.app')

@section('title', 'Регионы')
@section('page-title', 'Регионы каталога')

@section('content')
    <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Регионы каталога</h1>
            <p class="mt-1 text-sm text-gray-500">Управление региональными вариантами материалов.</p>
        </div>
        <a href="{{ route('admin.regions.create') }}"
           class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
            + Добавить регион
        </a>
    </div>

    <div class="mb-6 rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
        <form method="GET" action="{{ route('admin.regions.index') }}" class="flex flex-col gap-3 sm:flex-row">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Название или код"
                   class="min-w-0 flex-1 rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">

            <select name="status" class="rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
                <option value="">Все регионы</option>
                <option value="active" @selected(request('status') === 'active')>Активные</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Неактивные</option>
            </select>

            <div class="flex gap-2">
                <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Найти</button>
                <a href="{{ route('admin.regions.index') }}"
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
                        <th class="px-4 py-3">Название</th>
                        <th class="px-4 py-3">Код</th>
                        <th class="px-4 py-3">Порядок</th>
                        <th class="px-4 py-3">Варианты материалов</th>
                        <th class="px-4 py-3">Статус</th>
                        <th class="px-4 py-3">Действия</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($regions as $region)
                        <tr class="hover:bg-gray-50">
                            <td class="whitespace-nowrap px-4 py-3 text-gray-500">{{ $region->id }}</td>
                            <td class="whitespace-nowrap px-4 py-3 font-medium text-gray-900">{{ $region->name }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-gray-600">{{ $region->code }}</td>
                            <td class="px-4 py-3 text-gray-600">{{ $region->sort_order }}</td>
                            <td class="px-4 py-3 text-gray-600">{{ $region->material_variants_count }}</td>
                            <td class="whitespace-nowrap px-4 py-3">
                                @if($region->is_active)
                                    <span class="rounded-full bg-green-50 px-2.5 py-1 text-xs font-medium text-green-700">Активен</span>
                                @else
                                    <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600">Неактивен</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <a href="{{ route('admin.regions.edit', $region) }}" class="font-medium text-blue-600 hover:text-blue-800">Изменить</a>
                                @if($region->is_active)
                                    <form method="POST" action="{{ route('admin.regions.destroy', $region) }}"
                                          class="ml-3 inline" onsubmit="return confirm('Деактивировать регион?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="font-medium text-red-600 hover:text-red-800">Деактивировать</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-10 text-center text-gray-500">Регионы не найдены.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($regions->hasPages())
            <div class="border-t border-gray-200 px-4 py-3">{{ $regions->withQueryString()->links() }}</div>
        @endif
    </div>
@endsection
