<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('material_revisions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('material_variant_id')
                ->constrained('material_variants')
                ->cascadeOnDelete();

            $table->unsignedInteger('version');

            $table->enum('status', [
                'draft',
                'published',
                'archived',
            ])->default('draft');

            $table->string('title');

            $table->text('description')->nullable();

            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('saved_at')->nullable();
            $table->timestamp('published_at')->nullable();

            $table->timestamps();

            $table->unique(
                ['material_variant_id', 'version'],
                'material_revision_version_unique'
            );

            $table->index(
                ['material_variant_id', 'status'],
                'material_revision_status_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('material_revisions');
    }
};
