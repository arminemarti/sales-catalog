@extends('layouts.app')

@section('title', 'Редактирование региона')
@section('page-title', 'Редактирование региона')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Редактирование региона</h1>
        <p class="mt-1 text-sm text-gray-500">{{ $region->name }}</p>
    </div>

    <div class="max-w-3xl rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
        <form method="POST" action="{{ route('admin.regions.update', $region) }}" class="space-y-5">
            @method('PUT')
            @include('admin.regions._form')
        </form>
    </div>
@endsection
