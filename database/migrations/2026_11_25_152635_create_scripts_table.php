<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('scripts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('revision_id')
                ->unique()
                ->constrained('material_revisions')
                ->cascadeOnDelete();

            $table->longText('content');

            $table->string('stage')->nullable();
            $table->string('channel')->nullable();

            // Внутренние заметки менеджера.
            // Не должны попадать в копируемый текст скрипта.
            $table->longText('internal_notes')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scripts');
    }
};
