-- SQL para adicionar nível 3 (Afiliado) ao sistema
-- Execute no seu MySQL HostGator

-- 1. Modificar o campo nivel para aceitar nível 3
ALTER TABLE usuarios MODIFY COLUMN nivel TINYINT DEFAULT 2;

-- Agora você pode definir usuários como afiliados manualmente:
-- UPDATE usuarios SET nivel = 3 WHERE username = 'nome_do_afiliado';
-- 
-- Níveis:
-- 1 = Admin
-- 2 = Usuário Normal (jogo difícil)
-- 3 = Afiliado (jogo fácil)
