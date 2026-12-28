@php
    $user = auth()->user();
    $isAdmin = $user && $user->role === 'admin';
@endphp

<aside class="hidden w-64 shrink-0 border-r border-gray-200 bg-white lg:block">
    <div class="sticky top-0 flex h-screen flex-col">
        <div class="border-b border-gray-100 px-6 py-5">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 text-lg font-bold text-gray-900">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-600 text-white">
                    SC
                </span>
                <span>Sales Catalog</span>
            </a>
        </div>

        <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-5">
            <p class="mb-3 px-3 text-xs font-semibold uppercase tracking-wider text-gray-400">
                Основное
            </p>

            <a href="{{ route('dashboard') }}"
                class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
               {{ request()->routeIs('dashboard') ? 'bg-blue-50 text-blue-700' : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900' }}">
                <span class="w-5 text-center">⌂</span>
                Главная
            </a>

            <a href="{{ route('catalog.index') }}"
                class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
               {{ request()->routeIs('catalog.*') ? 'bg-blue-50 text-blue-700' : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900' }}">
                <span class="w-5 text-center">▤</span>
                Каталог материалов
            </a>

            @if($isAdmin)
                <div class="mb-3 mt-8 px-3 text-xs font-semibold uppercase tracking-wider text-gray-400">
                    Администрирование
                </div>

                <a href="{{ route('admin.users.index') }}"
                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                                   {{ request()->routeIs('admin.users.*') ? 'bg-blue-50 text-blue-700' : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900' }}">
                    <span class="w-5 text-center">♙</span>
                    Пользователи
                </a>

                <a href="{{ route('admin.directions.index') }}"
                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                                   {{ request()->routeIs('admin.directions.*') ? 'bg-blue-50 text-blue-700' : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900' }}">
                    <span class="w-5 text-center">◇</span>
                    Направления
                </a>

                <a href="{{ route('admin.products.index') }}"
                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                                   {{ request()->routeIs('admin.products.*') ? 'bg-blue-50 text-blue-700' : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900' }}">
                    <span class="w-5 text-center">▦</span>
                    Продукты
                </a>

                <a href="{{ route('admin.regions.index') }}"
                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                                   {{ request()->routeIs('admin.regions.*') ? 'bg-blue-50 text-blue-700' : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900' }}">
                    <span class="w-5 text-center">◎</span>
                    Регионы
                </a>

                <a href="{{ route('admin.languages.index') }}"
                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                                   {{ request()->routeIs('admin.languages.*') ? 'bg-blue-50 text-blue-700' : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900' }}">
                    <span class="w-5 text-center">文</span>
                    Языки
                </a>
            @endif
        </nav>

        <div class="border-t border-gray-100 p-4">
            <div class="truncate text-sm font-medium text-gray-800">
                {{ $user->name }}
            </div>
            <div class="mt-1 text-xs text-gray-500">
                {{ ucfirst($user->role) }}
            </div>
        </div>
    </div>
</aside>