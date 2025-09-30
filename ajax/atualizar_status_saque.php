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
$saque_id = intval($_POST['saque_id']);
$novo_status = $_POST['status'];

// Validar status
if (!in_array($novo_status, ['concluida', 'cancelada'])) {
    echo json_encode(['success' => false, 'message' => 'Status inválido']);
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

// Buscar solicitação
$stmt = $conn->prepare("SELECT s.*, u.saldo FROM solicitacoes_saque s INNER JOIN usuarios u ON s.user_id = u.id WHERE s.id = ?");
$stmt->bind_param("i", $saque_id);
$stmt->execute();
$result = $stmt->get_result();
$saque = $result->fetch_assoc();

if (!$saque) {
    echo json_encode(['success' => false, 'message' => 'Solicitação não encontrada']);
    exit();
}

// Verificar se já foi processada
if ($saque['status'] != 'pendente') {
    echo json_encode(['success' => false, 'message' => 'Esta solicitação já foi processada']);
    exit();
}

// Iniciar transação
$conn->begin_transaction();

try {
    // Se cancelada, devolver o valor ao usuário
    if ($novo_status == 'cancelada') {
        $novo_saldo = $saque['saldo'] + $saque['valor'];
        
        // Atualizar saldo
        $update_stmt = $conn->prepare("UPDATE usuarios SET saldo = ? WHERE id = ?");
        $update_stmt->bind_param("di", $novo_saldo, $saque['user_id']);
        $update_stmt->execute();
        
        // Registrar transação de devolução
        $trans_stmt = $conn->prepare("INSERT INTO transacoes (user_id, tipo, valor, saldo_anterior, saldo_atual, descricao) VALUES (?, ?, ?, ?, ?, ?)");
        $descricao = "Saque cancelado - Valor devolvido";
        $tipo = 'ganho';
        $trans_stmt->bind_param("isddds", $saque['user_id'], $tipo, $saque['valor'], $saque['saldo'], $novo_saldo, $descricao);
        $trans_stmt->execute();
        $trans_stmt->close();
        $update_stmt->close();
    }
    
    // Atualizar status da solicitação
    $status_stmt = $conn->prepare("UPDATE solicitacoes_saque SET status = ?, admin_id = ? WHERE id = ?");
    $status_stmt->bind_param("sii", $novo_status, $admin_id, $saque_id);
    $status_stmt->execute();
    
    $conn->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Status atualizado com sucesso'
    ]);
    
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => 'Erro ao atualizar status']);
}

$stmt->close();
if (isset($status_stmt)) $status_stmt->close();
$conn->close();
?>
