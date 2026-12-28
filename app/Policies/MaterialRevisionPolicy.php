<?php

namespace App\Policies;

use App\Models\MaterialRevision;
use App\Models\MaterialVariant;
use App\Models\User;

class MaterialRevisionPolicy
{
    /**
     * Просмотр редакции.
     */
    public function view(
        User $user,
        MaterialRevision $revision
    ): bool {
        if ($user->isEditor()) {
            return true;
        }

        $variant = $revision->variant;

        return $revision->status === MaterialRevision::STATUS_PUBLISHED
            && $variant !== null
            && $variant->published_revision_id === $revision->id;
    }

    /**
     * Создание новой редакции.
     */
    public function create(
        User $user,
        MaterialVariant $variant
    ): bool {
        return $user->isEditor()
            && $variant->material()->exists();
    }

    /**
     * Изменение содержимого редакции.
     */
    public function update(
        User $user,
        MaterialRevision $revision
    ): bool {
        return $user->isEditor()
            && $revision->status === MaterialRevision::STATUS_DRAFT;
    }

    /**
     * Сохранение скрипта.
     */
    public function saveScript(
        User $user,
        MaterialRevision $revision
    ): bool {
        return $this->update($user, $revision)
            && $revision->variant()
                ->whereHas('material', function ($query) {
                    $query->where('type', 'script');
                })
                ->exists();
    }

    /**
     * Загрузка PDF.
     */
    public function uploadProposal(
        User $user,
        MaterialRevision $revision
    ): bool {
        return $this->update($user, $revision)
            && $revision->variant()
                ->whereHas('material', function ($query) {
                    $query->where('type', 'proposal');
                })
                ->exists();
    }

    /**
     * Публикация редакции.
     */
    public function publish(
        User $user,
        MaterialRevision $revision
    ): bool {
        if (!$user->isEditor()) {
            return false;
        }

        if ($revision->status !== MaterialRevision::STATUS_DRAFT) {
            return false;
        }

        // Публиковать можно только редакцию
        // с сохранённым содержимым.
        $material = $revision->variant?->material;

        if (!$material) {
            return false;
        }

        if ($material->type === 'script') {
            return $revision->script()->exists();
        }

        if ($material->type === 'proposal') {
            return $revision->proposal()->exists();
        }

        return false;
    }

    /**
     * Скачивание PDF.
     */
    public function downloadProposal(
        User $user,
        MaterialRevision $revision
    ): bool {
        if ($user->isEditor()) {
            return $revision->proposal()->exists();
        }

        return $revision->status === MaterialRevision::STATUS_PUBLISHED
            && $revision->proposal()->exists()
            && $revision->variant?->published_revision_id === $revision->id;
    }
}
