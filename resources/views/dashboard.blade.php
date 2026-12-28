@extends('layouts.app')

@section('title', 'Главная')
@section('page-title', 'Главная')

@section('content')
    @php
        $user = auth()->user();
        $isAdmin = $user->isAdmin();
        $isEditor = $user->isEditor();
    @endphp

    <div class="space-y-8">

        <section>
            <p class="text-sm font-medium text-blue-600">
                Sales Catalog
            </p>

            <h2 class="mt-2 text-3xl font-bold tracking-tight text-gray-900">
                Добро пожаловать, {{ $user->name }}!
            </h2>

            <p class="mt-2 text-gray-500">
                Рабочее пространство для управления материалами и каталогом.
            </p>
        </section>

        <section class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-3">

            <a href="{{ route('catalog.index') }}"
                class="group rounded-2xl border border-gray-200 bg-white p-6 shadow-sm transition hover:-translate-y-1 hover:border-blue-300 hover:shadow-md">

                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-blue-50 text-2xl text-blue-700">
                    ▤
                </div>

                <h3 class="mt-5 text-lg font-semibold text-gray-900">
                    Каталог материалов
                </h3>

                <p class="mt-2 text-sm leading-6 text-gray-500">
                    Поиск скриптов и коммерческих предложений по направлениям,
                    продуктам, регионам и языкам.
                </p>

                <span class="mt-5 inline-flex items-center gap-2 text-sm font-semibold text-blue-600">
                    Открыть каталог →
                </span>
            </a>

            @if($isEditor)
                <a href="{{ route('editor.materials.index') }}"
                    class="group rounded-2xl border border-gray-200 bg-white p-6 shadow-sm transition hover:-translate-y-1 hover:border-purple-300 hover:shadow-md">

                    <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-purple-50 text-2xl text-purple-700">
                        ✎
                    </div>

                    <h3 class="mt-5 text-lg font-semibold text-gray-900">
                        Управление материалами
                    </h3>

                    <p class="mt-2 text-sm leading-6 text-gray-500">
                        Создание материалов, редактирование редакций,
                        управление вариантами и публикациями.
                    </p>

                    <span class="mt-5 inline-flex items-center gap-2 text-sm font-semibold text-purple-600">
                        Перейти к материалам →
                    </span>
                </a>
            @endif

            @if($isAdmin)
                <a href="{{ route('admin.users.index') }}"
                    class="group rounded-2xl border border-gray-200 bg-white p-6 shadow-sm transition hover:-translate-y-1 hover:border-amber-300 hover:shadow-md">

                    <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-amber-50 text-2xl text-amber-700">
                        ♙
                    </div>

                    <h3 class="mt-5 text-lg font-semibold text-gray-900">
                        Администрирование
                    </h3>

                    <p class="mt-2 text-sm leading-6 text-gray-500">
                        Управление пользователями, направлениями,
                        продуктами, регионами и языками.
                    </p>

                    <span class="mt-5 inline-flex items-center gap-2 text-sm font-semibold text-blue-600">
                        Управлять системой →
                    </span>
                </a>
            @endif

        </section>

        <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">

            <h3 class="text-lg font-semibold text-gray-900">
                Информация об аккаунте
            </h3>

            <dl class="mt-5 grid grid-cols-1 gap-5 sm:grid-cols-2">

                <div>
                    <dt class="text-sm text-gray-500">Имя пользователя</dt>
                    <dd class="mt-1 font-medium text-gray-900">
                        {{ $user->name }}
                    </dd>
                </div>

                <div>
                    <dt class="text-sm text-gray-500">Email</dt>
                    <dd class="mt-1 font-medium text-gray-900">
                        {{ $user->email }}
                    </dd>
                </div>

                <div>
                    <dt class="text-sm text-gray-500">Роль</dt>
                    <dd class="mt-1">
                        @if($isAdmin)
                            <span class="inline-flex rounded-full bg-purple-50 px-3 py-1 text-xs font-semibold text-purple-700">
                                Администратор
                            </span>
                        @elseif($isEditor)
                            <span class="inline-flex rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">
                                Редактор
                            </span>
                        @else
                            <span class="inline-flex rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-700">
                                Менеджер
                            </span>
                        @endif
                    </dd>
                </div>

            </dl>
        </section>

    </div>
@endsection
