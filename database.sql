-- ============================================
-- SISTEMA DE ESTOQUE - OFICINA AC AUTOMOTIVO
-- Script SQL completo - Rodar no phpMyAdmin
-- ============================================

CREATE DATABASE IF NOT EXISTS oficina_ac CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE oficina_ac;

-- Tabela de usuários
CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    senha VARCHAR(255) NOT NULL,
    perfil ENUM('admin','vendedor') NOT NULL DEFAULT 'vendedor',
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabela de peças
CREATE TABLE IF NOT EXISTS pecas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(150) NOT NULL,
    codigo VARCHAR(50) NOT NULL UNIQUE,
    descricao TEXT,
    quantidade INT DEFAULT 0,
    estoque_minimo INT DEFAULT 5,
    valor_compra DECIMAL(10,2) DEFAULT 0.00,
    valor_venda DECIMAL(10,2) DEFAULT 0.00,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabela de movimentações de estoque
CREATE TABLE IF NOT EXISTS movimentacoes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    peca_id INT NOT NULL,
    tipo ENUM('entrada','saida') NOT NULL,
    quantidade INT NOT NULL,
    observacao VARCHAR(255),
    usuario_id INT,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (peca_id) REFERENCES pecas(id),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
);

-- Tabela de vendas
CREATE TABLE IF NOT EXISTS vendas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cliente VARCHAR(150),
    total DECIMAL(10,2) DEFAULT 0.00,
    usuario_id INT,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
);

-- Tabela de itens de venda
CREATE TABLE IF NOT EXISTS itens_venda (
    id INT AUTO_INCREMENT PRIMARY KEY,
    venda_id INT NOT NULL,
    peca_id INT NOT NULL,
    quantidade INT NOT NULL,
    valor_unitario DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (venda_id) REFERENCES vendas(id),
    FOREIGN KEY (peca_id) REFERENCES pecas(id)
);

-- Tabela de orçamentos
CREATE TABLE IF NOT EXISTS orcamentos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cliente VARCHAR(150) NOT NULL,
    total DECIMAL(10,2) DEFAULT 0.00,
    observacao TEXT,
    usuario_id INT,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
);

-- Tabela de itens de orçamento
CREATE TABLE IF NOT EXISTS itens_orcamento (
    id INT AUTO_INCREMENT PRIMARY KEY,
    orcamento_id INT NOT NULL,
    peca_id INT NOT NULL,
    quantidade INT NOT NULL,
    valor_unitario DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (orcamento_id) REFERENCES orcamentos(id),
    FOREIGN KEY (peca_id) REFERENCES pecas(id)
);

-- Usuário padrão: admin / admin123
INSERT INTO usuarios (nome, email, senha, perfil) VALUES
('Administrador', 'admin@oficina.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Peças de exemplo
INSERT INTO pecas (nome, codigo, descricao, quantidade, estoque_minimo, valor_compra, valor_venda) VALUES
('Compressor Sanden 508', 'COMP-001', 'Compressor universal para sistemas automotivos', 8, 3, 320.00, 520.00),
('Filtro Secador Universal', 'FILT-001', 'Filtro secador para sistemas R134a', 25, 10, 45.00, 85.00),
('Válvula de Expansão TXV', 'VALV-001', 'Válvula termostática de expansão', 12, 5, 68.00, 120.00),
('Gás Refrigerante R134a 750g', 'GAS-001', 'Gás refrigerante R134a lata 750g', 40, 15, 38.00, 65.00),
('Evaporador Monza/Kadett', 'EVAP-001', 'Evaporador original para Monza e Kadett', 4, 2, 180.00, 295.00),
('Condensador Universal 60x30', 'COND-001', 'Condensador universal alumínio 60x30cm', 6, 3, 220.00, 380.00),
('Mangueira Alta Pressão Kit', 'MANG-001', 'Kit mangueiras alta e baixa pressão', 15, 5, 95.00, 165.00),
('O-Ring Kit Completo', 'ORING-001', 'Kit anéis de vedação para AC automotivo', 50, 20, 12.00, 28.00);

-- ============================================
-- ATUALIZAÇÃO: Tabela de clientes
-- Rodar se já tiver o banco criado
-- ============================================
CREATE TABLE IF NOT EXISTS clientes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(150) NOT NULL,
    cpf_cnpj VARCHAR(20),
    telefone VARCHAR(20),
    email VARCHAR(100),
    endereco VARCHAR(255),
    cidade VARCHAR(100),
    observacao TEXT,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
