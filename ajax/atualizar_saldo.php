<?php
require_once '../config.php';

header('Content-Type: application/json');

// Verificar se usuário está logado
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Usuário não logado']);
    exit();
}

// Verificação básica de CSRF para requisições GET de mesmo domínio
if (isset($_SERVER['HTTP_REFERER']) && 
    !str_contains($_SERVER['HTTP_REFERER'], $_SERVER['HTTP_HOST'])) {
    echo json_encode(['success' => false, 'message' => 'Requisição não autorizada']);
    exit();
}

$user_id = $_SESSION['user_id'];
$saldo = obterSaldoUsuario($user_id);

echo json_encode([
    'success' => true,
    'saldo' => number_format($saldo, 2, ',', '.')
]);
?>