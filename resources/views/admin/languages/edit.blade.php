@extends('layouts.app')

@section('content')
    <div class="container">
        <h1 class="mb-4">Редактирование языка</h1>

        <form action="{{ route('admin.languages.update', $language) }}" method="POST">
            @method('PUT')

            @include('admin.languages._form')
        </form>
    </div>
@endsection