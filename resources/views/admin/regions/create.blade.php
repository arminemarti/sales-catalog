@extends('layouts.app')

@section('title', 'Создание региона')
@section('page-title', 'Создание региона')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Создание региона</h1>
        <p class="mt-1 text-sm text-gray-500">Добавьте регион для материалов каталога.</p>
    </div>

    <div class="max-w-3xl rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
        <form method="POST" action="{{ route('admin.regions.store') }}" class="space-y-5">
            @include('admin.regions._form')
        </form>
    </div>
@endsection
