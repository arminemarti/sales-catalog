<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('material_variants', function (Blueprint $table) {
            $table->foreign('published_revision_id')
                ->references('id')
                ->on('material_revisions')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('material_variants', function (Blueprint $table) {
            $table->dropForeign(['published_revision_id']);
        });
    }
};
