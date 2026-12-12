-- Jalankan SATU KALI pada database lama yang masih memakai skema bahasa Inggris.
-- Cadangkan database terlebih dahulu melalui phpMyAdmin sebelum menjalankan migrasi.
USE masakin;

RENAME TABLE
  categories TO kategori,
  recipes TO resep,
  recipe_ingredients TO bahan_resep,
  recipe_steps TO langkah_resep,
  shopping_list_items TO daftar_belanja,
  app_state TO keadaan_aplikasi;

ALTER TABLE resep DROP FOREIGN KEY fk_recipes_category;
ALTER TABLE bahan_resep DROP FOREIGN KEY fk_ingredients_recipe;
ALTER TABLE langkah_resep DROP FOREIGN KEY fk_steps_recipe;

ALTER TABLE kategori
  CHANGE COLUMN name nama VARCHAR(40) NOT NULL,
  CHANGE COLUMN created_at dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;

ALTER TABLE resep
  CHANGE COLUMN category_id kategori_id BIGINT UNSIGNED NULL,
  CHANGE COLUMN name nama VARCHAR(160) NOT NULL,
  CHANGE COLUMN description deskripsi TEXT NOT NULL,
  CHANGE COLUMN servings porsi SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  CHANGE COLUMN cooking_time waktu_masak SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  CHANGE COLUMN is_favorite favorit BOOLEAN NOT NULL DEFAULT FALSE,
  CHANGE COLUMN created_at dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CHANGE COLUMN updated_at diubah_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

ALTER TABLE resep
  ADD CONSTRAINT fk_resep_kategori FOREIGN KEY (kategori_id) REFERENCES kategori(id)
    ON UPDATE CASCADE ON DELETE SET NULL,
  DROP INDEX idx_recipes_category,
  DROP INDEX idx_recipes_favorite,
  ADD INDEX idx_resep_kategori (kategori_id),
  ADD INDEX idx_resep_favorit (favorit);

ALTER TABLE bahan_resep
  CHANGE COLUMN recipe_id id_resep BIGINT UNSIGNED NOT NULL,
  CHANGE COLUMN position urutan SMALLINT UNSIGNED NOT NULL,
  CHANGE COLUMN ingredient bahan JSON NOT NULL,
  ADD CONSTRAINT fk_bahan_resep_resep FOREIGN KEY (id_resep) REFERENCES resep(id)
    ON DELETE CASCADE,
  DROP INDEX uq_ingredients_position,
  ADD UNIQUE KEY uq_bahan_resep_urutan (id_resep, urutan);

ALTER TABLE langkah_resep
  CHANGE COLUMN recipe_id id_resep BIGINT UNSIGNED NOT NULL,
  CHANGE COLUMN position urutan SMALLINT UNSIGNED NOT NULL,
  CHANGE COLUMN instruction instruksi TEXT NOT NULL,
  ADD CONSTRAINT fk_langkah_resep_resep FOREIGN KEY (id_resep) REFERENCES resep(id)
    ON DELETE CASCADE,
  DROP INDEX uq_steps_position,
  ADD UNIQUE KEY uq_langkah_resep_urutan (id_resep, urutan);

ALTER TABLE daftar_belanja
  CHANGE COLUMN name nama VARCHAR(255) NOT NULL,
  CHANGE COLUMN is_checked sudah_dibeli BOOLEAN NOT NULL DEFAULT FALSE,
  CHANGE COLUMN created_at dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;

ALTER TABLE keadaan_aplikasi
  CHANGE COLUMN profile_name nama_profil VARCHAR(50) NOT NULL DEFAULT 'Dapur keluarga',
  CHANGE COLUMN shopping_items daftar_belanja JSON NOT NULL,
  CHANGE COLUMN updated_at diubah_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;
