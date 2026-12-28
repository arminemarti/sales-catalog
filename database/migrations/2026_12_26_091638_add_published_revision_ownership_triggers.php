<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        // Эти триггеры используют синтаксис MySQL/MariaDB.
        // SQLite применяется в тестах и пропускает их создание.
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER material_variants_check_published_revision_insert
            BEFORE INSERT ON material_variants
            FOR EACH ROW
            BEGIN
                IF NEW.published_revision_id IS NOT NULL THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'A variant cannot be created with a published revision';
                END IF;
            END
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER material_variants_check_published_revision_update
            BEFORE UPDATE ON material_variants
            FOR EACH ROW
            BEGIN
                DECLARE v_revision_variant_id BIGINT UNSIGNED DEFAULT NULL;

                IF NEW.published_revision_id IS NOT NULL THEN
                    SELECT material_variant_id
                    INTO v_revision_variant_id
                    FROM material_revisions
                    WHERE id = NEW.published_revision_id;

                    IF v_revision_variant_id IS NULL
                        OR v_revision_variant_id <> NEW.id THEN
                        SIGNAL SQLSTATE '45000'
                            SET MESSAGE_TEXT = 'Published revision must belong to the same material variant';
                    END IF;
                END IF;
            END
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER material_revisions_prevent_published_owner_change
            BEFORE UPDATE ON material_revisions
            FOR EACH ROW
            BEGIN
                IF NEW.material_variant_id <> OLD.material_variant_id
                    AND EXISTS (
                        SELECT 1
                        FROM material_variants
                        WHERE published_revision_id = OLD.id
                    ) THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'Cannot change owner of a published revision';
                END IF;
            END
        SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::unprepared(
            'DROP TRIGGER IF EXISTS material_revisions_prevent_published_owner_change'
        );

        DB::unprepared(
            'DROP TRIGGER IF EXISTS material_variants_check_published_revision_update'
        );

        DB::unprepared(
            'DROP TRIGGER IF EXISTS material_variants_check_published_revision_insert'
        );
    }
};
