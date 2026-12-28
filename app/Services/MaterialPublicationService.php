<?php

namespace App\Services;

use App\Models\MaterialRevision;
use App\Models\MaterialVariant;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MaterialPublicationService
{
    /**
     * Публикация редакции.
     */
    public function publish(MaterialRevision $revision): MaterialRevision
    {
        return DB::transaction(function () use ($revision) {
            $variant = MaterialVariant::query()
                ->lockForUpdate()
                ->findOrFail($revision->material_variant_id);

            $revision = MaterialRevision::query()
                ->lockForUpdate()
                ->findOrFail($revision->id);

            if ((int) $revision->material_variant_id !== (int) $variant->id) {
                throw ValidationException::withMessages([
                    'revision' => 'Редакция не принадлежит этому варианту материала.',
                ]);
            }

            $material = $variant->material;

            if (!$material) {
                throw ValidationException::withMessages([
                    'material' => 'Материал не найден.',
                ]);
            }

            if ($revision->status !== MaterialRevision::STATUS_DRAFT) {
                throw ValidationException::withMessages([
                    'revision' => 'Опубликовать можно только черновик.',
                ]);
            }

            // Проверяем предыдущую опубликованную редакцию.
            $oldRevision = $this->getCurrentPublishedRevision($variant);

            if ($oldRevision) {
                $oldRevision->update([
                    'status' => MaterialRevision::STATUS_ARCHIVED,
                ]);
            }

            if (
                $material->type === 'script'
                && !$revision->script()->exists()
            ) {
                throw ValidationException::withMessages([
                    'content' => 'Сначала сохраните содержимое скрипта.',
                ]);
            }

            if (
                $material->type === 'proposal'
                && !$revision->proposal()->exists()
            ) {
                throw ValidationException::withMessages([
                    'file' => 'Сначала загрузите PDF коммерческого предложения.',
                ]);
            }

            $revision->update([
                'status' => MaterialRevision::STATUS_PUBLISHED,
                'published_at' => now(),
            ]);

            $variant->update([
                'published_revision_id' => $revision->id,
            ]);

            return $revision->fresh();
        });
    }

    /**
     * Снятие варианта материала с публикации.
     */
    public function unpublish(MaterialVariant $variant): void
    {
        DB::transaction(function () use ($variant) {
            $variant = MaterialVariant::query()
                ->lockForUpdate()
                ->findOrFail($variant->id);

            if (!$variant->published_revision_id) {
                return;
            }

            $revision = $this->getCurrentPublishedRevision($variant);

            $revision->update([
                'status' => MaterialRevision::STATUS_ARCHIVED,
            ]);

            $variant->update([
                'published_revision_id' => null,
            ]);
        });
    }

    /**
     * Получение и проверка текущей опубликованной редакции.
     */
    private function getCurrentPublishedRevision(
        MaterialVariant $variant
    ): ?MaterialRevision {
        if (!$variant->published_revision_id) {
            return null;
        }

        $revision = MaterialRevision::query()
            ->lockForUpdate()
            ->find($variant->published_revision_id);

        if (!$revision) {
            throw ValidationException::withMessages([
                'revision' => 'Опубликованная редакция не найдена.',
            ]);
        }

        if ((int) $revision->material_variant_id !== (int) $variant->id) {
            throw ValidationException::withMessages([
                'revision' => 'Опубликованная редакция принадлежит другому варианту материала.',
            ]);
        }

        if ($revision->status !== MaterialRevision::STATUS_PUBLISHED) {
            throw ValidationException::withMessages([
                'revision' => 'Статус опубликованной редакции не соответствует текущему состоянию варианта.',
            ]);
        }

        return $revision;
    }
}
