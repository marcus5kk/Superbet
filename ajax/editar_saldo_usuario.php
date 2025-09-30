<?php
require_once '../config.php';

header('Content-Type: application/json');

// Verificar se usuário está logado e é admin
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Usuário não logado']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método não permitido']);
    exit();
}

$admin_id = $_SESSION['user_id'];
$user_id = intval($_POST['user_id']);
$novo_saldo = floatval($_POST['novo_saldo']);

if ($novo_saldo < 0) {
    echo json_encode(['success' => false, 'message' => 'Saldo não pode ser negativo']);
    exit();
}

$conn = conectarDB();

// Verificar se é admin
$stmt = $conn->prepare("SELECT nivel FROM usuarios WHERE id = ?");
$stmt->bind_param("i", $admin_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user || $user['nivel'] != 1) {
    echo json_encode(['success' => false, 'message' => 'Acesso negado']);
    exit();
}

// Buscar saldo atual do usuário
$stmt = $conn->prepare("SELECT saldo, username FROM usuarios WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$usuario = $result->fetch_assoc();

if (!$usuario) {
    echo json_encode(['success' => false, 'message' => 'Usuário não encontrado']);
    exit();
}

$saldo_anterior = $usuario['saldo'];

// Iniciar transação
$conn->begin_transaction();

try {
    // Atualizar saldo
    $update_stmt = $conn->prepare("UPDATE usuarios SET saldo = ? WHERE id = ?");
    $update_stmt->bind_param("di", $novo_saldo, $user_id);
    $update_stmt->execute();
    
    // Registrar transação
    $diferenca = $novo_saldo - $saldo_anterior;
    $tipo = $diferenca >= 0 ? 'ganho' : 'perda';
    $descricao = "Saldo ajustado pelo admin - " . ($diferenca >= 0 ? '+' : '') . number_format(abs($diferenca), 2, ',', '.');
    
    $trans_stmt = $conn->prepare("INSERT INTO transacoes (user_id, tipo, valor, saldo_anterior, saldo_atual, descricao) VALUES (?, ?, ?, ?, ?, ?)");
    $valor_abs = abs($diferenca);
    $trans_stmt->bind_param("isddds", $user_id, $tipo, $valor_abs, $saldo_anterior, $novo_saldo, $descricao);
    $trans_stmt->execute();
    
    $conn->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Saldo atualizado com sucesso',
        'novo_saldo' => number_format($novo_saldo, 2, ',', '.')
    ]);
    
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => 'Erro ao atualizar saldo']);
}

$stmt->close();
if (isset($update_stmt)) $update_stmt->close();
if (isset($trans_stmt)) $trans_stmt->close();
$conn->close();
?>
