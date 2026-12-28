@extends('layouts.app')

@section('title', 'Пользователи')
@section('page-title', 'Управление пользователями')

@section('content')
    <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Пользователи</h1>
            <p class="mt-1 text-sm text-gray-500">Управление учётными записями и ролями сотрудников.</p>
        </div>

        <a href="{{ route('admin.users.create') }}"
           class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
            + Создать пользователя
        </a>
    </div>

    <div class="mb-6 rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
        <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-col gap-3 sm:flex-row">
            <input type="text" name="search" value="{{ $search }}"
                   placeholder="Имя или email"
                   class="min-w-0 flex-1 rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">

            <div class="flex gap-2">
                <button type="submit"
                        class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                    Найти
                </button>
                <a href="{{ route('admin.users.index') }}"
                   class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    Сбросить
                </a>
            </div>
        </form>
    </div>

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                    <tr>
                        <th class="px-4 py-3">ID</th>
                        <th class="px-4 py-3">Имя</th>
                        <th class="px-4 py-3">Email</th>
                        <th class="px-4 py-3">Роль</th>
                        <th class="px-4 py-3">Дата создания</th>
                        <th class="px-4 py-3">Действия</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100">
                    @forelse($users as $user)
                        <tr class="hover:bg-gray-50">
                            <td class="whitespace-nowrap px-4 py-3 text-gray-500">{{ $user->id }}</td>

                            <td class="whitespace-nowrap px-4 py-3 font-medium text-gray-900">
                                <div class="flex items-center gap-3">
                                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-blue-50 text-sm font-semibold text-blue-700">
                                        {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                                    </span>
                                    {{ $user->name }}
                                    @if(auth()->user()->is($user))
                                        <span class="rounded-full bg-blue-50 px-2 py-0.5 text-xs font-medium text-blue-700">Вы</span>
                                    @endif
                                </div>
                            </td>

                            <td class="whitespace-nowrap px-4 py-3 text-gray-600">{{ $user->email }}</td>

                            <td class="whitespace-nowrap px-4 py-3">
                                @php
                                    $roleClasses = [
                                        'admin' => 'bg-purple-50 text-purple-700',
                                        'editor' => 'bg-blue-50 text-blue-700',
                                        'manager' => 'bg-gray-100 text-gray-700',
                                    ];
                                @endphp
                                <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $roleClasses[$user->role] ?? 'bg-gray-100 text-gray-700' }}">
                                    {{ ucfirst($user->role) }}
                                </span>
                            </td>

                            <td class="whitespace-nowrap px-4 py-3 text-gray-600">
                                {{ $user->created_at?->format('d.m.Y H:i') }}
                            </td>

                            <td class="whitespace-nowrap px-4 py-3">
                                <a href="{{ route('admin.users.edit', $user) }}"
                                   class="font-medium text-blue-600 hover:text-blue-800">
                                    Изменить
                                </a>

                                @if(!auth()->user()->is($user))
                                    <form method="POST" action="{{ route('admin.users.destroy', $user) }}"
                                          class="ml-3 inline"
                                          onsubmit="return confirm('Удалить пользователя {{ addslashes($user->name) }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="font-medium text-red-600 hover:text-red-800">
                                            Удалить
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-gray-500">
                                Пользователи не найдены.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($users->hasPages())
            <div class="border-t border-gray-200 px-4 py-3">
                {{ $users->withQueryString()->links() }}
            </div>
        @endif
    </div>
@endsection
