@extends('layouts.app')

@section('title', 'Редактирование продукта')
@section('page-title', 'Редактирование продукта')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Редактирование продукта</h1>
        <p class="mt-1 text-sm text-gray-500">{{ $product->name }}</p>
    </div>

    <div class="max-w-3xl rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
        <form method="POST" action="{{ route('admin.products.update', $product) }}" class="space-y-5">
            @method('PUT')
            @include('admin.products._form')
        </form>
    </div>
@endsection
