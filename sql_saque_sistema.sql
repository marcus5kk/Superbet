-- SQL para adicionar sistema de saque e níveis de usuário
-- Execute no seu MySQL HostGator

-- 1. Adicionar campo 'nivel' na tabela usuarios (1=admin, 2=usuario)
ALTER TABLE usuarios ADD COLUMN nivel TINYINT DEFAULT 2 AFTER status;

-- 2. Definir usuário 'admin' como administrador (nivel 1)
UPDATE usuarios SET nivel = 1 WHERE username = 'admin';

-- 3. Criar tabela de solicitações de saque
CREATE TABLE IF NOT EXISTS solicitacoes_saque (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    valor DECIMAL(10,2) NOT NULL,
    chave_pix VARCHAR(255) NOT NULL,
    status ENUM('pendente', 'concluida', 'cancelada') DEFAULT 'pendente',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    admin_id INT NULL,
    observacao TEXT NULL,
    FOREIGN KEY (user_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (admin_id) REFERENCES usuarios(id) ON DELETE SET NULL
);

-- 4. Criar índices para performance
CREATE INDEX idx_solicitacoes_user_id ON solicitacoes_saque(user_id);
CREATE INDEX idx_solicitacoes_status ON solicitacoes_saque(status);
CREATE INDEX idx_solicitacoes_created ON solicitacoes_saque(created_at);
