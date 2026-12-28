<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('material_variants', function (Blueprint $table) {
            $table->id();

            $table->foreignId('material_id')
                ->constrained('materials')
                ->cascadeOnDelete();

            $table->foreignId('region_id')
                ->constrained('regions')
                ->restrictOnDelete();

            $table->foreignId('language_id')
                ->constrained('languages')
                ->restrictOnDelete();

            // Указатель на текущую опубликованную редакцию.
            $table->foreignId('published_revision_id')
                ->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->unique(
                ['material_id', 'region_id', 'language_id'],
                'material_variant_unique'
            );

            $table->index(['region_id', 'language_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('material_variants');
    }
};
