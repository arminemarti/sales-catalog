<form method="POST" action="{{ $action }}" class="space-y-5">
    @csrf

    @if($method !== 'POST')
        @method('PUT')
    @endif

    <div>
        <label for="name" class="mb-1.5 block text-sm font-medium text-gray-700">
            Имя *
        </label>
        <input id="name" type="text" name="name"
               value="{{ old('name', $user?->name) }}"
               required maxlength="255"
               autocomplete="name"
               class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">

        @error('name')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="email" class="mb-1.5 block text-sm font-medium text-gray-700">
            Email *
        </label>
        <input id="email" type="email" name="email"
               value="{{ old('email', $user?->email) }}"
               required autocomplete="email"
               class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">

        @error('email')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="role" class="mb-1.5 block text-sm font-medium text-gray-700">
            Роль *
        </label>
        <select id="role" name="role" required
                @disabled($user && auth()->user()->is($user))
                class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100 disabled:bg-gray-100 disabled:text-gray-500">
            @foreach($roles as $role)
                <option value="{{ $role }}" @selected(old('role', $user?->role ?? 'manager') === $role)>
                    {{ ucfirst($role) }}
                </option>
            @endforeach
        </select>

        @if($user && auth()->user()->is($user))
            <input type="hidden" name="role" value="{{ $user->role }}">
            <p class="mt-1 text-xs text-gray-500">
                Нельзя изменить роль собственной учётной записи.
            </p>
        @endif

        @error('role')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="border-t border-gray-100 pt-5">
        <h2 class="text-sm font-semibold text-gray-900">Пароль</h2>

        @if($user)
            <p class="mt-1 text-xs text-gray-500">
                Оставьте поля пустыми, если не нужно менять текущий пароль.
            </p>
        @else
            <p class="mt-1 text-xs text-gray-500">
                Пароль должен содержать не менее 12 символов.
            </p>
        @endif
    </div>

    <div>
        <label for="password" class="mb-1.5 block text-sm font-medium text-gray-700">
            {{ $user ? 'Новый пароль' : 'Пароль *' }}
        </label>
        <input id="password" type="password" name="password"
               @required(!$user) minlength="12"
               autocomplete="new-password"
               class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">

        @error('password')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="password_confirmation" class="mb-1.5 block text-sm font-medium text-gray-700">
            Подтверждение пароля
        </label>
        <input id="password_confirmation" type="password" name="password_confirmation"
               @required(!$user)
               autocomplete="new-password"
               class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
    </div>

    <div class="flex flex-wrap items-center gap-3 border-t border-gray-100 pt-5">
        <button type="submit"
                class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
            Сохранить
        </button>

        <a href="{{ route('admin.users.index') }}"
           class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">
            Отмена
        </a>
    </div>
</form>
