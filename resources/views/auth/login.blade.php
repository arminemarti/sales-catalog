<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f8fafc">

    <title>Вход | {{ config('app.name', 'Sales Catalog') }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-slate-100 antialiased">

    <main class="flex min-h-screen items-center justify-center px-4 py-12">

        <div class="w-full max-w-md">

            {{-- Логотип и название --}}
            <div class="mb-8 text-center">
                <div
                    class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-blue-600 text-2xl font-bold text-white shadow-lg shadow-blue-200">
                    SC
                </div>

                <h1 class="text-3xl font-bold tracking-tight text-slate-900">
                    Sales Catalog
                </h1>

                <p class="mt-2 text-sm text-slate-500">
                    Система управления материалами и продажами
                </p>
            </div>

            {{-- Форма авторизации --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xl shadow-slate-200/60 sm:p-8">

                <div class="mb-7">
                    <h2 class="text-xl font-semibold text-slate-900">
                        Добро пожаловать
                    </h2>

                    <p class="mt-1 text-sm text-slate-500">
                        Войдите в свою учётную запись
                    </p>
                </div>

                {{-- Ошибки авторизации --}}
                @if ($errors->any())
                    <div class="mb-6 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700" role="alert">
                        <p class="mb-2 font-semibold">
                            Не удалось выполнить вход
                        </p>

                        <ul class="list-inside list-disc space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('login.store') }}" class="space-y-5">
                    @csrf

                    {{-- Email --}}
                    <div>
                        <label for="email" class="mb-2 block text-sm font-medium text-slate-700">
                            Электронная почта
                        </label>

                        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                            autocomplete="username" placeholder="name@example.com"
                            class="block w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-4 focus:ring-blue-100">
                    </div>

                    {{-- Пароль --}}
                    <div>
                        <label for="password" class="mb-2 block text-sm font-medium text-slate-700">
                            Пароль
                        </label>

                        <input id="password" type="password" name="password" required autocomplete="current-password"
                            placeholder="Введите пароль"
                            class="block w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-4 focus:ring-blue-100">
                    </div>

                    {{-- Запомнить --}}
                    <div class="flex items-center">
                        <label for="remember" class="flex cursor-pointer items-center gap-2 text-sm text-slate-600">
                            <input id="remember" type="checkbox" name="remember" value="1" @checked(old('remember'))
                                class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">

                            Запомнить меня
                        </label>
                    </div>

                    {{-- Кнопка --}}
                    <button type="submit"
                        class="flex w-full items-center justify-center rounded-xl bg-blue-600 px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-200">
                        Войти в систему
                    </button>
                </form>
            </div>

            <p class="mt-6 text-center text-xs text-slate-400">
                Sales Catalog &copy; {{ date('Y') }}
            </p>

        </div>
    </main>

</body>

</html>