<?php

namespace App\Policies;

use App\Models\MaterialVariant;
use App\Models\User;

class MaterialVariantPolicy
{
    /**
     * Просмотр варианта.
     */
    public function view(
        User $user,
        MaterialVariant $variant
    ): bool {
        if ($user->isEditor()) {
            return true;
        }

        return $variant->published_revision_id !== null
            && $variant->publishedRevision()
                ->where('status', 'published')
                ->exists();
    }

    /**
     * Создание новой редакции.
     */
    public function createRevision(
        User $user,
        MaterialVariant $variant
    ): bool {
        return $user->isEditor()
            && $variant->material()->exists();
    }

    /**
     * Снятие с публикации.
     */
    public function unpublish(
        User $user,
        MaterialVariant $variant
    ): bool {
        return $user->isEditor()
            && $variant->published_revision_id !== null;
    }
}
