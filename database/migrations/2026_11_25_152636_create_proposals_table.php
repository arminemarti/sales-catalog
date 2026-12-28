<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('proposals', function (Blueprint $table) {
            $table->id();

            $table->foreignId('revision_id')
                ->unique()
                ->constrained('material_revisions')
                ->cascadeOnDelete();

            $table->string('original_filename');

            $table->string('file_path');

            $table->string('mime_type', 100)->default('application/pdf');

            $table->unsignedBigInteger('file_size');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proposals');
    }
};
