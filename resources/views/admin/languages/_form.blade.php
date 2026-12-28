@csrf

<div class="mb-3">
    <label for="name" class="form-label">Название языка</label>

    <input type="text" id="name" name="name" class="form-control @error('name') is-invalid @enderror"
        value="{{ old('name', $language->name ?? '') }}" required>

    @error('name')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label for="code" class="form-label">Код языка</label>

    <input type="text" id="code" name="code" class="form-control @error('code') is-invalid @enderror"
        value="{{ old('code', $language->code ?? '') }}" maxlength="10" placeholder="Например: hy, ru, en" required>

    @error('code')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label for="sort_order" class="form-label">Порядок сортировки</label>

    <input type="number" id="sort_order" name="sort_order"
        class="form-control @error('sort_order') is-invalid @enderror"
        value="{{ old('sort_order', $language->sort_order ?? 0) }}" min="0" required>

    @error('sort_order')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="form-check mb-3">
    <input type="checkbox" id="is_active" name="is_active" value="1" class="form-check-input" @checked(old('is_active', $language->is_active ?? true))>

    <label for="is_active" class="form-check-label">
        Активен
    </label>
</div>

<button type="submit" class="btn btn-primary">
    Сохранить
</button>

<a href="{{ route('admin.languages.index') }}" class="btn btn-secondary">
    Отмена
</a>