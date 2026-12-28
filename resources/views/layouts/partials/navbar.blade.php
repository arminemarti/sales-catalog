<header class="sticky top-0 z-30 border-b border-gray-200 bg-white">
    <div class="flex min-h-16 items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">

        <div class="flex items-center gap-3">
            <a href="{{ route('dashboard') }}" class="text-lg font-bold text-gray-900 lg:hidden">
                Sales Catalog
            </a>

            <div class="hidden lg:block">
                <h1 class="text-lg font-semibold text-gray-800">
                    @yield('page-title', 'Рабочая панель')
                </h1>
            </div>
        </div>

        <div class="flex items-center gap-3">
            <div class="hidden text-right sm:block">
                <div class="text-sm font-medium text-gray-800">
                    {{ auth()->user()->name }}
                </div>
                <div class="text-xs text-gray-500">
                    {{ auth()->user()->email }}
                </div>
            </div>

            <div
                class="flex h-9 w-9 items-center justify-center rounded-full bg-blue-100 text-sm font-semibold text-blue-700">
                {{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
            </div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                    class="rounded-lg border border-gray-200 px-3 py-2 text-sm font-medium text-gray-600 transition hover:border-red-200 hover:bg-red-50 hover:text-red-700">
                    Выйти
                </button>
            </form>
        </div>
    </div>

    <div class="border-t border-gray-100 px-4 py-2 lg:hidden">
        <details>
            <summary class="cursor-pointer list-none text-sm font-medium text-gray-600">
                ☰ Открыть меню
            </summary>

            <nav class="mt-3 grid gap-1 pb-2">
                <a href="{{ route('dashboard') }}"
                    class="rounded-lg px-3 py-2 text-sm {{ request()->routeIs('dashboard') ? 'bg-blue-50 text-blue-700' : 'text-gray-600 hover:bg-gray-100' }}">
                    Главная
                </a>

                <a href="{{ route('catalog.index') }}"
                    class="rounded-lg px-3 py-2 text-sm {{ request()->routeIs('catalog.*') ? 'bg-blue-50 text-blue-700' : 'text-gray-600 hover:bg-gray-100' }}">
                    Каталог материалов
                </a>

                @if(auth()->user()->role === 'admin')
                    <div class="px-3 pt-3 text-xs font-semibold uppercase text-gray-400">
                        Администрирование
                    </div>

                    <a href="{{ route('admin.users.index') }}"
                        class="rounded-lg px-3 py-2 text-sm text-gray-600 hover:bg-gray-100">Пользователи</a>
                    <a href="{{ route('admin.directions.index') }}"
                        class="rounded-lg px-3 py-2 text-sm text-gray-600 hover:bg-gray-100">Направления</a>
                    <a href="{{ route('admin.products.index') }}"
                        class="rounded-lg px-3 py-2 text-sm text-gray-600 hover:bg-gray-100">Продукты</a>
                    <a href="{{ route('admin.regions.index') }}"
                        class="rounded-lg px-3 py-2 text-sm text-gray-600 hover:bg-gray-100">Регионы</a>
                    <a href="{{ route('admin.languages.index') }}"
                        class="rounded-lg px-3 py-2 text-sm text-gray-600 hover:bg-gray-100">Языки</a>
                @endif
            </nav>
        </details>
    </div>
</header>