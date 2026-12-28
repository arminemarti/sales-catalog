<?php

namespace App\Policies;

use App\Models\Material;
use App\Models\User;

class MaterialPolicy
{
    /**
     * Просмотр списка материалов.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Просмотр конкретного материала.
     */
    public function view(User $user, Material $material): bool
    {
        // Редактор и администратор могут видеть все материалы.
        if ($user->isEditor()) {
            return true;
        }

        // Менеджер видит материал, если у него
        // есть хотя бы один опубликованный вариант.
        return $material->variants()
            ->whereNotNull('published_revision_id')
            ->whereHas('publishedRevision', function ($query) {
                $query->where('status', 'published');
            })
            ->exists();
    }

    /**
     * Создание материала.
     */
    public function create(User $user): bool
    {
        return $user->isEditor();
    }

    /**
     * Редактирование основных данных материала.
     */
    public function update(User $user, Material $material): bool
    {
        return $user->isEditor();
    }

    /**
     * Удаление материала.
     */
    public function delete(User $user, Material $material): bool
    {
        return $user->isAdmin();
    }

    /**
     * Просмотр истории редакций.
     */
    public function viewHistory(User $user, Material $material): bool
    {
        return $user->isEditor();
    }
}
