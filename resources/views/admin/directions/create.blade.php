@extends('layouts.app')

@section('title', 'Новое направление')
@section('page-title', 'Создание направления')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Создание направления</h1>
        <p class="mt-1 text-sm text-gray-500">Заполните информацию о новом направлении каталога.</p>
    </div>

    <div class="max-w-3xl rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
        <form method="POST" action="{{ route('admin.directions.store') }}" class="space-y-5">
            @include('admin.directions._form')
        </form>
    </div>
@endsection
