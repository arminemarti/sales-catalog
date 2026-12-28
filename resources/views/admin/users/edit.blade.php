@extends('layouts.app')

@section('title', 'Редактирование пользователя')
@section('page-title', 'Редактирование пользователя')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Редактирование пользователя</h1>
        <p class="mt-1 text-sm text-gray-500">
            Изменение учётной записи: {{ $user->name }}
        </p>
    </div>

    <div class="max-w-3xl rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
        @include('admin.users._form', [
            'user' => $user,
            'action' => route('admin.users.update', $user),
            'method' => 'PUT',
        ])
    </div>
@endsection
