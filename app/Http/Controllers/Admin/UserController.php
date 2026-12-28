<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    /**
     * Список пользователей.
     */
    public function index(Request $request)
    {
        $search = $request->string('search')->trim()->toString();

        $users = User::query()
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.users.index', compact('users', 'search'));
    }

    /**
     * Форма создания пользователя.
     */
    public function create()
    {
        return view('admin.users.create', [
            'roles' => User::availableRoles(),
        ]);
    }

    /**
     * Создание пользователя.
     */
    public function store(StoreUserRequest $request)
    {
        $data = $request->validated();

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => $data['role'],
        ]);

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Пользователь успешно создан.');
    }

    /**
     * Форма редактирования.
     */
    public function edit(User $user)
    {
        return view('admin.users.edit', [
            'user' => $user,
            'roles' => User::availableRoles(),
        ]);
    }

    /**
     * Обновление пользователя.
     */
    public function update(UpdateUserRequest $request, User $user)
    {
        $data = $request->validated();

        if (
            $request->user()->is($user)
            && $data['role'] !== $user->role
        ) {
            return back()
                ->withErrors([
                    'role' => 'Нельзя изменить собственную роль.',
                ])
                ->withInput();
        }

        DB::transaction(function () use ($data, $user) {
            $lockedUser = User::query()
                ->lockForUpdate()
                ->findOrFail($user->id);

            // Не допускаем удаления последнего администратора
            // через изменение его роли.
            if (
                $lockedUser->isAdmin()
                && $data['role'] !== User::ROLE_ADMIN
            ) {
                $admins = User::query()
                    ->where('role', User::ROLE_ADMIN)
                    ->lockForUpdate()
                    ->get();

                if ($admins->count() <= 1) {
                    abort(422, 'Нельзя изменить роль последнего администратора.');
                }
            }

            $lockedUser->name = $data['name'];
            $lockedUser->email = $data['email'];
            $lockedUser->role = $data['role'];

            if (!empty($data['password'])) {
                $lockedUser->password = $data['password'];
            }

            $lockedUser->save();
        });

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Данные пользователя обновлены.');
    }

    /**
     * Удаление пользователя.
     */
    public function destroy(Request $request, User $user)
    {
        if ($request->user()->is($user)) {
            return back()->withErrors([
                'user' => 'Нельзя удалить собственную учётную запись.',
            ]);
        }

        DB::transaction(function () use ($user) {
            $lockedUser = User::query()
                ->lockForUpdate()
                ->findOrFail($user->id);

            if ($lockedUser->isAdmin()) {
                $admins = User::query()
                    ->where('role', User::ROLE_ADMIN)
                    ->lockForUpdate()
                    ->get();

                if ($admins->count() <= 1) {
                    abort(422, 'Нельзя удалить последнего администратора.');
                }
            }

            $lockedUser->delete();
        });

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Пользователь удалён.');
    }
}