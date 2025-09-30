<?php
// Configurações da base de dados
// Configuração para HostGator/Produção
define('DB_HOST', 'localhost');
define('DB_USERNAME', 'seu_usuario_mysql');
define('DB_PASSWORD', 'sua_senha_mysql');
define('DB_NAME', 'gaming_platform');

// Configuração para desenvolvimento local (descomente se necessário)
// define('DB_HOST', 'localhost');
// define('DB_USERNAME', 'root');
// define('DB_PASSWORD', '');
// define('DB_NAME', 'gaming_platform');

// Configurações da aplicação
// Para desenvolvimento local
// define('SITE_URL', 'http://localhost:5000');

// Para produção - trocar pelo seu domínio real
define('SITE_URL', 'https://superbet.mvsites.com.br');
define('SITE_NAME', 'SuperBet');

// Configurações de sessão
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0); // Definir como 1 em HTTPS
session_start();

// Função para conectar à base de dados
function conectarDB() {
    $conn = new mysqli(DB_HOST, DB_USERNAME, DB_PASSWORD, DB_NAME);
    
    if ($conn->connect_error) {
        die("Erro de conexão: " . $conn->connect_error);
    }
    
    $conn->set_charset("utf8mb4");
    return $conn;
}

// Função para verificar se o usuário está logado
function verificarLogin() {
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['username'])) {
        header('Location: index.php');
        exit();
    }
}

// Função para obter saldo do usuário
function obterSaldoUsuario($user_id) {
    $conn = conectarDB();
    $stmt = $conn->prepare("SELECT saldo FROM usuarios WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $saldo = $row['saldo'];
    } else {
        $saldo = 0.00;
    }
    
    $stmt->close();
    $conn->close();
    return $saldo;
}

// Função para limpar dados de entrada
function limparInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Função para gerar token CSRF
function gerarCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Função para verificar token CSRF
function verificarCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
?>