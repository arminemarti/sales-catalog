@extends('layouts.app')

@section('title', 'Новый продукт')
@section('page-title', 'Создание продукта')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Создание продукта</h1>
        <p class="mt-1 text-sm text-gray-500">Добавьте продукт в одно из активных направлений.</p>
    </div>

    <div class="max-w-3xl rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
        @if($directions->isEmpty())
            <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                Нет активных направлений. Сначала создайте или активируйте направление.
            </div>
            <a href="{{ route('admin.directions.index') }}"
               class="mt-4 inline-flex rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
                К направлениям
            </a>
        @else
            <form method="POST" action="{{ route('admin.products.store') }}" class="space-y-5">
                @include('admin.products._form')
            </form>
        @endif
    </div>
@endsection
