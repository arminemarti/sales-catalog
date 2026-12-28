<?php

namespace App\Services;

use App\Models\Material;
use App\Models\MaterialRevision;
use App\Models\MaterialVariant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MaterialService
{
    /**
     * Создание материала.
     */
    public function createMaterial(array $data, User $user): Material
    {
        return Material::create([
            'direction_id' => $data['direction_id'],
            'product_id' => $data['product_id'] ?? null,
            'type' => $data['type'],
            'created_by' => $user->id,
        ]);
    }

    /**
     * Создание варианта материала для региона и языка.
     */
    public function createVariant(
        Material $material,
        int $regionId,
        int $languageId
    ): MaterialVariant {
        return MaterialVariant::create([
            'material_id' => $material->id,
            'region_id' => $regionId,
            'language_id' => $languageId,
        ]);
    }

    /**
     * Создание нового черновика.
     *
     * Номер версии увеличивается автоматически.
     */
    public function createDraft(
        MaterialVariant $variant,
        array $data,
        User $user
    ): MaterialRevision {
        return DB::transaction(function () use ($variant, $data, $user) {

            // Блокируем вариант, чтобы два запроса
            // одновременно не создали одинаковую версию.
            $variant = MaterialVariant::query()
                ->lockForUpdate()
                ->findOrFail($variant->id);

            $lastVersion = $variant->revisions()
                ->max('version');

            $nextVersion = ($lastVersion ?? 0) + 1;

            return $variant->revisions()->create([
                'version' => $nextVersion,
                'status' => MaterialRevision::STATUS_DRAFT,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'created_by' => $user->id,
                'saved_at' => now(),
            ]);
        });
    }

    /**
     * Создание материала, варианта и первой редакции
     * в одной транзакции.
     */
    public function createMaterialWithDraft(
        array $materialData,
        array $variantData,
        array $revisionData,
        User $user
    ): MaterialRevision {
        return DB::transaction(function () use ($materialData, $variantData, $revisionData, $user) {
            $material = $this->createMaterial($materialData, $user);

            $variant = $this->createVariant(
                $material,
                (int) $variantData['region_id'],
                (int) $variantData['language_id']
            );

            return $this->createDraft(
                $variant,
                $revisionData,
                $user
            );
        });
    }
}
