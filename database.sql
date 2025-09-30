-- Base de dados da plataforma de jogos
-- Para uso com HostGator e MySQL

-- Criação da base de dados
CREATE DATABASE IF NOT EXISTS gaming_platform CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gaming_platform;

-- Tabela de usuários
CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    saldo DECIMAL(10,2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    status ENUM('ativo', 'inativo') DEFAULT 'ativo'
);

-- Tabela de transações (depósitos e saques)
CREATE TABLE IF NOT EXISTS transacoes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    tipo ENUM('deposito', 'saque', 'ganho', 'perda') NOT NULL,
    valor DECIMAL(10,2) NOT NULL,
    saldo_anterior DECIMAL(10,2) NOT NULL,
    saldo_atual DECIMAL(10,2) NOT NULL,
    descricao VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES usuarios(id) ON DELETE CASCADE
);

-- Tabela de jogos disponíveis
CREATE TABLE IF NOT EXISTS jogos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    descricao TEXT,
    status ENUM('ativo', 'manutencao', 'inativo') DEFAULT 'ativo',
    arquivo VARCHAR(100) NOT NULL,
    icone VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabela de histórico de partidas
CREATE TABLE IF NOT EXISTS historico_partidas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    jogo_id INT NOT NULL,
    resultado ENUM('vitoria', 'derrota', 'empate') NOT NULL,
    valor_apostado DECIMAL(10,2) DEFAULT 0.00,
    valor_ganho DECIMAL(10,2) DEFAULT 0.00,
    detalhes JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (jogo_id) REFERENCES jogos(id) ON DELETE CASCADE
);

-- Tabela de sessões (opcional para segurança)
CREATE TABLE IF NOT EXISTS sessoes (
    id VARCHAR(128) PRIMARY KEY,
    user_id INT NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP NOT NULL,
    FOREIGN KEY (user_id) REFERENCES usuarios(id) ON DELETE CASCADE
);

-- Inserção dos jogos iniciais
INSERT INTO jogos (nome, descricao, arquivo, status) VALUES 
('Jogo da Velha', 'Jogo clássico contra a máquina', 'velha.php', 'ativo'),
('Roleta', 'Jogo de roleta com apostas', 'roleta.php', 'manutencao'),
('BlackJack', 'Jogo de cartas 21', 'blackjack.php', 'manutencao'),
('Jogo da Memória', 'Teste sua memória', 'memoria.php', 'manutencao'),
('Cara ou Coroa', 'Aposte no resultado da moeda', 'caracoroa.php', 'manutencao'),
('Pedra Papel Tesoura', 'Clássico jogo contra a máquina', 'ppt.php', 'manutencao');

-- Criação de índices para performance
CREATE INDEX idx_usuarios_username ON usuarios(username);
CREATE INDEX idx_usuarios_email ON usuarios(email);
CREATE INDEX idx_transacoes_user_id ON transacoes(user_id);
CREATE INDEX idx_transacoes_created_at ON transacoes(created_at);
CREATE INDEX idx_historico_user_id ON historico_partidas(user_id);
CREATE INDEX idx_historico_jogo_id ON historico_partidas(jogo_id);
CREATE INDEX idx_sessoes_user_id ON sessoes(user_id);
CREATE INDEX idx_sessoes_expires_at ON sessoes(expires_at);

-- Usuário de teste (senha: 123456)
INSERT INTO usuarios (username, email, password, saldo) VALUES 
('admin', 'admin@teste.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 100.00);