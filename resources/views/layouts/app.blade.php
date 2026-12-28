<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>
        @hasSection('title')
            @yield('title') | {{ config('app.name', 'Sales Catalog') }}
        @else
            {{ config('app.name', 'Sales Catalog') }}
        @endif
    </title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>

<body class="min-h-screen bg-gray-50 text-gray-900 antialiased">

    <div class="flex min-h-screen">

        @include('layouts.partials.sidebar')

        <div class="flex min-w-0 flex-1 flex-col">

            @include('layouts.partials.navbar')

            <main class="w-full flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">

                <div class="mx-auto max-w-7xl">

                    @if(session('success'))
                        <div class="mb-6 flex items-start gap-3 rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-800"
                            role="alert">
                            <span class="font-bold">✓</span>
                            <span>{{ session('success') }}</span>
                        </div>
                    @endif

                    @if(session('error'))
                        <div class="mb-6 flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800"
                            role="alert">
                            <span class="font-bold">!</span>
                            <span>{{ session('error') }}</span>
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="mb-6 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800"
                            role="alert">

                            <p class="mb-2 font-semibold">
                                Пожалуйста, исправьте ошибки:
                            </p>

                            <ul class="list-inside list-disc space-y-1">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @yield('content')

                </div>
            </main>

            <footer class="border-t border-gray-200 bg-white px-6 py-4">
                <div class="mx-auto max-w-7xl text-center text-xs text-gray-400">
                    Sales Catalog &copy; {{ date('Y') }}
                </div>
            </footer>

        </div>
    </div>

    @stack('scripts')
</body>
</html>
