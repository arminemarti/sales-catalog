@extends('layouts.app')

@section('title', 'Создание пользователя')
@section('page-title', 'Создание пользователя')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Создание пользователя</h1>
        <p class="mt-1 text-sm text-gray-500">Добавьте нового сотрудника и назначьте ему роль.</p>
    </div>

    <div class="max-w-3xl rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
        @include('admin.users._form', [
            'user' => null,
            'action' => route('admin.users.store'),
            'method' => 'POST',
        ])
    </div>
@endsection
