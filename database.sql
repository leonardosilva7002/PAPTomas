-- =====================================================================
--  CleanSheet Co. — base de dados
--  Importar no phpMyAdmin (separador "Importar") ou:
--    C:\xampp\mysql\bin\mysql.exe -u root < database.sql
-- =====================================================================
SET NAMES utf8mb4;   -- garante os acentos mesmo importando pela linha de comandos
CREATE DATABASE IF NOT EXISTS cleansheet CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cleansheet;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS order_items, orders, product_images, product_sizes, product_colors, products, newsletter, admins;
SET FOREIGN_KEY_CHECKS = 1;

-- Administradores (só estes entram no gestor)
CREATE TABLE admins (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(50)  NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Produtos
CREATE TABLE products (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name         VARCHAR(100) NOT NULL,
  cut          ENUM('Flat','Roll','Negative','Hybrid') NOT NULL,
  description  VARCHAR(255) NOT NULL,
  long_desc    TEXT         NOT NULL,
  price        DECIMAL(8,2) NOT NULL,
  old_price    DECIMAL(8,2) NULL,
  featured     TINYINT(1)   NOT NULL DEFAULT 0,   -- aparece na página inicial
  active       TINYINT(1)   NOT NULL DEFAULT 1,   -- 0 = escondido da loja
  created_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Cores de cada produto
CREATE TABLE product_colors (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id  INT UNSIGNED NOT NULL,
  name        VARCHAR(50)  NOT NULL,
  hex         CHAR(7)      NOT NULL,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Imagens de cada cor de um produto (guarda só o caminho do ficheiro, ex.: uploads/products/abc123.jpg)
-- Em cada cor, a de menor "position" é a imagem principal.
CREATE TABLE product_images (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id  INT UNSIGNED NOT NULL,
  color_id    INT UNSIGNED NULL,               -- a que cor pertence a imagem
  path        VARCHAR(255) NOT NULL,
  position    TINYINT UNSIGNED NOT NULL DEFAULT 1,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (product_id, position),
  INDEX idx_images_color (color_id),
  FOREIGN KEY (product_id) REFERENCES products(id)       ON DELETE CASCADE,
  FOREIGN KEY (color_id)   REFERENCES product_colors(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Tamanhos e stock de cada produto
CREATE TABLE product_sizes (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id  INT UNSIGNED NOT NULL,
  size        TINYINT UNSIGNED NOT NULL,
  stock       INT UNSIGNED NOT NULL DEFAULT 0,
  UNIQUE KEY uq_product_size (product_id, size),
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Encomendas
CREATE TABLE orders (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_name  VARCHAR(100) NOT NULL,
  email          VARCHAR(120) NOT NULL,
  phone          VARCHAR(20)  NULL,
  address        VARCHAR(200) NOT NULL,
  postal_code    VARCHAR(10)  NOT NULL,
  city           VARCHAR(80)  NOT NULL,
  payment_method VARCHAR(30)  NOT NULL,
  subtotal       DECIMAL(9,2) NOT NULL,
  shipping       DECIMAL(6,2) NOT NULL,
  total          DECIMAL(9,2) NOT NULL,
  status         ENUM('pendente','paga','enviada','concluida','cancelada') NOT NULL DEFAULT 'pendente',
  created_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (status), INDEX (created_at)
) ENGINE=InnoDB;

-- Linhas de cada encomenda (guarda o nome/preço no momento da compra)
CREATE TABLE order_items (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id      INT UNSIGNED NOT NULL,
  product_id    INT UNSIGNED NULL,
  product_name  VARCHAR(100) NOT NULL,
  cut           VARCHAR(20)  NOT NULL,
  color_name    VARCHAR(50)  NOT NULL,
  color_hex     CHAR(7)      NOT NULL,
  size          TINYINT UNSIGNED NOT NULL,
  unit_price    DECIMAL(8,2) NOT NULL,
  qty           INT UNSIGNED NOT NULL,
  FOREIGN KEY (order_id)   REFERENCES orders(id)   ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Newsletter
CREATE TABLE newsletter (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email       VARCHAR(120) NOT NULL UNIQUE,
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
--  Dados iniciais
-- ---------------------------------------------------------------------
-- Administrador inicial:  utilizador  admin   |   password  Admin123!
-- (muda a password no gestor, em "Administradores")
INSERT INTO admins (username, password_hash) VALUES ('admin', '$2y$10$gbJxCf5pntLBGMULSSa8luaW8EzYyaeHiRf1tZ1pgpb/2bOU2KMA2');

INSERT INTO products (id,name,cut,description,long_desc,price,old_price,featured) VALUES
(1,'Aderência Pro','Negative','Palma extra-fina para sentir a bola.','Corte negative que cola a luva à mão, com palma de latex alemão de 4mm para máxima aderência em toques secos e defesas de reflexo. Ideal para guarda-redes que jogam com a bola colada às mãos.',54.90,NULL,1),
(2,'Chuva Extreme','Roll','Latex específico para jogo à chuva.','Palma com latex hidrofóbico que mantém a aderência mesmo com relva encharcada. Corte roll envolve os dedos para maior superfície de contacto e mais confiança em socos e desvios.',64.90,74.90,1),
(3,'Punho Reforçado','Flat','Proteção de dedos contra entorses.','Spines flexíveis nos quatro dedos que limitam a hiperextensão sem travar o punho fechado. Recomendada após lesão ou para quem joga em competições de contacto intenso.',59.90,NULL,1),
(4,'Treino Base','Flat','Durabilidade para treino diário.','Latex mais espesso e reforços nas costuras para aguentar treinos de terça a domingo. O corte flat facilita vestir e tirar entre exercícios.',29.90,NULL,0),
(5,'Jovem Roll','Roll','Corte generoso para mãos em crescimento.','Pensada para escolas de guarda-redes: corte roll mais largo, latex macio para não intimidar no primeiro contacto com a bola, e velcro reforçado para pulsos pequenos.',24.90,NULL,0),
(6,'Elite Hybrid','Hybrid','Combina corte negative e roll nos dedos.','Corte híbrido: negative na palma para sensibilidade, roll nos dedos para superfície de defesa. A escolha de quem joga a nível competitivo e quer o melhor dos dois mundos.',79.90,NULL,1),
(7,'Inverno Térmica','Negative','Forro térmico para jogos de inverno.','Forro interior térmico que mantém as mãos quentes sem perder sensibilidade. Corte negative ajustado, pensado para jogos de inverno em campos frios e húmidos.',49.90,59.90,0),
(8,'Guarda Distrital','Hybrid','Equilíbrio entre aderência e durabilidade.','Luva versátil para quem joga e treina com o mesmo par. Latex de dureza intermédia que equilibra aderência com uma vida útil mais longa.',44.90,NULL,0);

INSERT INTO product_colors (product_id,name,hex) VALUES
(1,'Verde Relva','#1FB66B'),(1,'Preto Noite','#2B2566'),(1,'Amarelo Sinalizador','#FFD23F'),
(2,'Azul Tempestade','#2E7BFF'),(2,'Cinza Chumbo','#7C84A8'),
(3,'Vermelho Cartão','#FF4A4A'),(3,'Preto Noite','#2B2566'),
(4,'Cinza Chumbo','#7C84A8'),(4,'Verde Relva','#1FB66B'),
(5,'Amarelo Sinalizador','#FFD23F'),(5,'Azul Tempestade','#2E7BFF'),
(6,'Preto Noite','#2B2566'),(6,'Vermelho Cartão','#FF4A4A'),
(7,'Verde Musgo','#4FA06A'),(7,'Cinza Chumbo','#7C84A8'),
(8,'Castanho Terra','#B07A45'),(8,'Preto Noite','#2B2566');

INSERT INTO product_sizes (product_id,size,stock) VALUES
(1,6,8),(1,7,12),(1,8,10),(1,9,6),
(2,7,9),(2,8,11),(2,9,7),(2,10,4),
(3,7,6),(3,8,8),(3,9,5),
(4,6,15),(4,7,20),(4,8,20),(4,9,14),(4,10,10),
(5,4,10),(5,5,12),(5,6,9),
(6,8,5),(6,9,6),(6,10,3),
(7,7,7),(7,8,9),(7,9,6),
(8,6,10),(8,7,14),(8,8,12),(8,9,8);
