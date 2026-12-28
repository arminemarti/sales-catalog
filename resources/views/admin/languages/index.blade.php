@extends('layouts.app')

@section('content')
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>Языки</h1>

            <a href="{{ route('admin.languages.create') }}" class="btn btn-primary">
                Добавить язык
            </a>
        </div>

        @if (session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
        @endif

        <form method="GET" action="{{ route('admin.languages.index') }}" class="row g-3 mb-4">

            <div class="col-md-5">
                <input type="text" name="search" class="form-control" placeholder="Название или код"
                    value="{{ request('search') }}">
            </div>

            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="">Все языки</option>
                    <option value="active" @selected(request('status') === 'active')>
                        Активные
                    </option>
                    <option value="inactive" @selected(request('status') === 'inactive')>
                        Неактивные
                    </option>
                </select>
            </div>

            <div class="col-md-4">
                <button class="btn btn-secondary" type="submit">
                    Найти
                </button>

                <a href="{{ route('admin.languages.index') }}" class="btn btn-outline-secondary">
                    Сбросить
                </a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-bordered table-striped align-middle">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Название</th>
                        <th>Код</th>
                        <th>Порядок</th>
                        <th>Вариантов материалов</th>
                        <th>Статус</th>
                        <th>Действия</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($languages as $language)
                        <tr>
                            <td>{{ $language->id }}</td>
                            <td>{{ $language->name }}</td>
                            <td>{{ $language->code }}</td>
                            <td>{{ $language->sort_order }}</td>
                            <td>{{ $language->material_variants_count }}</td>
                            <td>
                                @if ($language->is_active)
                                    <span class="badge bg-success">Активен</span>
                                @else
                                    <span class="badge bg-secondary">Неактивен</span>
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('admin.languages.edit', $language) }}" class="btn btn-sm btn-warning">
                                    Изменить
                                </a>

                                @if ($language->is_active)
                                    <form action="{{ route('admin.languages.destroy', $language) }}" method="POST" class="d-inline"
                                        onsubmit="return confirm('Деактивировать этот язык?')">
                                        @csrf
                                        @method('DELETE')

                                        <button type="submit" class="btn btn-sm btn-danger">
                                            Деактивировать
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center">
                                Языки не найдены.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $languages->links() }}
    </div>
@endsection