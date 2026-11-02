-- =====================================================================
--  Imagens por cor — alterações à base de dados
--  Importar no phpMyAdmin (separador "Importar") ou colar no separador "SQL".
--  Só precisas disto se já tinhas importado o database.sql anterior.
-- =====================================================================
SET NAMES utf8mb4;
USE cleansheet;

-- 1) Cada imagem passa a pertencer a uma cor (se a cor for apagada, as imagens dela também)
ALTER TABLE product_images
  ADD COLUMN color_id INT UNSIGNED NULL AFTER product_id,
  ADD INDEX idx_images_color (color_id),
  ADD CONSTRAINT fk_images_color FOREIGN KEY (color_id) REFERENCES product_colors(id) ON DELETE CASCADE;

-- 2) As imagens que já tinhas ficam associadas à primeira cor de cada produto
UPDATE product_images i
   SET i.color_id = (SELECT MIN(c.id) FROM product_colors c WHERE c.product_id = i.product_id)
 WHERE i.color_id IS NULL;
