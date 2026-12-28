@extends('layouts.app')

@section('content')
    <div class="container">
        <h1 class="mb-4">Добавление языка</h1>

        <form action="{{ route('admin.languages.store') }}" method="POST">
            @include('admin.languages._form')
        </form>
    </div>
@endsection