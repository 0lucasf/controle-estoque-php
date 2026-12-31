-- Garante UTF-8 na importação mesmo se o cliente MySQL/MariaDB
-- estiver com charset padrão latin1 (senão os acentos dos
-- exemplos entram duplicados: "Pão" vira "PÃ£o").
SET NAMES utf8mb4;

-- ============================================================
-- Sistema de Controle de Estoque — schema do banco de dados
-- MySQL 8 / MariaDB 10.4+
--
-- Como importar:
--   mysql -u root -p < database.sql
-- ou importe pelo phpMyAdmin.
-- ============================================================

CREATE DATABASE IF NOT EXISTS controle_estoque
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE controle_estoque;

-- Usuários que acessam o sistema
CREATE TABLE IF NOT EXISTS usuarios (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome       VARCHAR(100) NOT NULL,
    email      VARCHAR(150) NOT NULL UNIQUE,
    senha_hash VARCHAR(255) NOT NULL,
    criado_em  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE = InnoDB;

-- Produtos do estoque
CREATE TABLE IF NOT EXISTS produtos (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome           VARCHAR(150) NOT NULL,
    sku            VARCHAR(50)  NOT NULL UNIQUE,
    categoria      VARCHAR(80)  NOT NULL DEFAULT 'Geral',
    preco          DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    quantidade     INT NOT NULL DEFAULT 0,
    estoque_minimo INT NOT NULL DEFAULT 5,
    criado_em      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                   ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT ck_produto_preco CHECK (preco >= 0),
    CONSTRAINT ck_produto_quantidade CHECK (quantidade >= 0),
    CONSTRAINT ck_produto_minimo CHECK (estoque_minimo >= 0)
) ENGINE = InnoDB;

-- Movimentações de entrada e saída
CREATE TABLE IF NOT EXISTS movimentacoes (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    produto_id  INT UNSIGNED NOT NULL,
    usuario_id  INT UNSIGNED NOT NULL,
    tipo        ENUM('entrada', 'saida') NOT NULL,
    quantidade  INT NOT NULL,
    observacao  VARCHAR(255) NULL,
    criado_em   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_mov_produto
        FOREIGN KEY (produto_id) REFERENCES produtos (id)
        ON DELETE CASCADE,
    CONSTRAINT fk_mov_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
        ON DELETE RESTRICT,
    CONSTRAINT ck_mov_quantidade CHECK (quantidade > 0),
    INDEX idx_mov_produto (produto_id),
    INDEX idx_mov_criado (criado_em)
) ENGINE = InnoDB;

-- ------------------------------------------------------------
-- Dados de exemplo
-- ------------------------------------------------------------

-- Usuário de teste: admin@exemplo.com / senha: admin123
-- (hash gerado com password_hash(); troque a senha em uso real)
INSERT INTO usuarios (nome, email, senha_hash) VALUES
    ('Administrador', 'admin@exemplo.com',
     '$2y$10$K9R90/cUfJc1AKrx6QE0heq9sOryiVPi.2rdFIVSZWqF1RzZAnEZa')
ON DUPLICATE KEY UPDATE nome = VALUES(nome);

-- Exemplo pensado numa loja de materiais e gás de cidade pequena:
-- itens de giro rápido, com mínimo definido para não faltar no balcão.
INSERT INTO produtos (nome, sku, categoria, preco, quantidade, estoque_minimo) VALUES
    ('Botijão de gás 13kg (cheio)', 'GAS-13',  'Gás',        115.00, 26, 10),
    ('Registro de gás com mangueira', 'REG-01', 'Gás',        54.90,  3,  6),
    ('Cimento CP-II 50kg',          'CIM-50',  'Construção',  38.50, 80, 30),
    ('Tijolo cerâmico 8 furos (milheiro)', 'TIJ-08', 'Construção', 720.00, 4, 2),
    ('Areia lavada (m³)',           'ARE-01',  'Construção',  95.00, 12,  5),
    ('Tinta acrílica branca 18L',   'TIN-18',  'Pintura',    289.90,  2,  4),
    ('Lâmpada LED 9W bivolt',       'LAM-09',  'Elétrica',    12.90, 64, 20)
ON DUPLICATE KEY UPDATE nome = VALUES(nome);
