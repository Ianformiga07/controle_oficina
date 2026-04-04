-- ============================================
-- MIGRAÇÃO v2 — Controle de acesso (perfis)
-- Rodar no phpMyAdmin se já tiver o banco
-- ============================================

USE oficina_ac;

-- Adiciona coluna perfil na tabela usuarios (se não existir)
ALTER TABLE usuarios
    ADD COLUMN IF NOT EXISTS perfil ENUM('admin','vendedor') NOT NULL DEFAULT 'vendedor' AFTER email;

-- Define o primeiro usuário como admin
UPDATE usuarios SET perfil = 'admin' WHERE id = 1;
