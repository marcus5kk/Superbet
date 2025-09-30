# Gaming Platform - PHP/MySQL

## Overview

Plataforma de jogos online completa com sistema de autenticação, gerenciamento de saldo e apostas. Desenvolvida especificamente para compatibilidade com hospedagem HostGator usando MySQLi, com design responsivo e funcionalidade de jogos com apostas reais.

### Funcionalidades Principais
- Sistema completo de autenticação (registro, login, sessões)
- Gerenciamento de saldo de usuários (R$ 0,00 inicial)
- Lobby com 6 placeholders de jogos
- Jogo da velha totalmente funcional com IA inteligente
- Sistema de apostas com processamento seguro de resultados
- Histórico de partidas e transações
- Design responsivo mobile-first

## User Preferences

Preferred communication style: Simple, everyday language.
Database: MySQLi específico para compatibilidade HostGator
Design: Responsivo, mobile-first, Bootstrap 5
Security: Processamento server-side, proteção CSRF

## System Architecture

### Frontend Architecture
- **Framework**: Bootstrap 5 para responsividade
- **JavaScript**: Vanilla JS com AJAX para real-time updates
- **Componentes**: Modais para apostas, cards para jogos, tabuleiro interativo
- **Estado**: Gerenciado via sessões PHP e localStorage
- **Design**: Mobile-first, ícones Font Awesome

### Backend Architecture
- **Servidor**: PHP 8+ com servidor built-in para desenvolvimento
- **API**: Endpoints RESTful em `/ajax/` para operações AJAX
- **Lógica de Negócio**: Classes organizadas, funções específicas por jogo
- **Validação**: Server-side validation, sanitização de inputs
- **Segurança**: Hash de senhas, proteção CSRF, validação de sessões

### Data Layer
- **Database**: MySQL com MySQLi (compatibilidade HostGator)
- **Schema**: Tabelas para usuários, jogos, transações, histórico, sessões
- **Transações**: ACID compliance para operações financeiras
- **Queries**: Prepared statements para segurança
- **Backup**: Schema SQL completo em `database.sql`

### Authentication & Security
- **Autenticação**: Sessões PHP com password_hash/verify
- **Autorização**: Verificação de login em páginas protegidas
- **CSRF**: Proteção básica via HTTP_REFERER
- **Validação**: Server-side processing de resultados financeiros
- **Sanitização**: Escape de dados, prepared statements

### Gaming System
- **Jogo da Velha**: IA inteligente, detecção de vitórias/empates
- **Apostas**: Validação de saldo, débito na entrada, crédito no resultado
- **Resultados**: Processamento 100% server-side para evitar trapaça
- **Transações**: Registro completo de apostas, ganhos e perdas

## External Dependencies

### Core Dependencies
- **PHP**: 8.0+ com MySQLi extension
- **MySQL**: 5.7+ ou MariaDB equivalente
- **Bootstrap**: 5.3.x via CDN
- **Font Awesome**: 6.x para ícones
- **jQuery**: 3.x para AJAX operations

### Development Dependencies
- **Servidor**: PHP built-in server (php -S)
- **Debug**: Error reporting habilitado em desenvolvimento

### External Services
- **Hospedagem**: Otimizado para HostGator shared hosting
- **CDN**: Bootstrap e Font Awesome via CDN
- **Database**: MySQL compartilhado HostGator

## Database Schema

### Principais Tabelas
- `usuarios`: id, username, email, password_hash, saldo, created_at
- `jogos`: id, nome, descricao, status
- `transacoes`: user_id, tipo, valor, saldo_anterior, saldo_atual, timestamp
- `historico_partidas`: user_id, jogo_id, resultado, valor_apostado, valor_ganho
- `sessoes`: session_id, user_id, created_at, expires_at

### Sistema de Transações
- **Tipos**: 'aposta', 'ganho', 'perda'
- **Auditoria**: Saldo anterior/atual para rastreabilidade
- **Integridade**: Processed server-side, sem confiança no cliente

## Recent Changes (September 2025)

### Implementações Recentes
- Sistema completo de apostas no jogo da velha
- Correções críticas de segurança (remoção de endpoint vulnerável)
- Proteção CSRF em endpoints financeiros
- Processamento de resultados 100% server-side
- Modal de apostas responsivo no lobby
- Integração completa entre frontend e backend

### Arquivos Principais
- `index.php`: Página inicial com login/registro
- `lobby.php`: Lobby principal com seleção de jogos
- `velha.php`: Jogo da velha com sistema de apostas
- `config.php`: Configurações e funções globais
- `ajax/processar_aposta.php`: Processamento seguro de apostas
- `ajax/atualizar_saldo.php`: Atualização de saldo em tempo real

---

*Última atualização: Setembro 2025 - Sistema de apostas implementado com segurança*