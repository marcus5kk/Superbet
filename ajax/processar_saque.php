<?php
require_once '../config.php';

header('Content-Type: application/json');

// Verificar se usuário está logado
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Usuário não logado']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método não permitido']);
    exit();
}

// Verificação CSRF
if (!isset($_SERVER['HTTP_REFERER']) || 
    !str_contains($_SERVER['HTTP_REFERER'], $_SERVER['HTTP_HOST'])) {
    echo json_encode(['success' => false, 'message' => 'Requisição não autorizada']);
    exit();
}

$user_id = $_SESSION['user_id'];
$valor_saque = floatval($_POST['valor_saque']);
$chave_pix = limparInput($_POST['chave_pix']);

// Validações
if ($valor_saque <= 0) {
    echo json_encode(['success' => false, 'message' => 'Valor de saque inválido']);
    exit();
}

if (empty($chave_pix)) {
    echo json_encode(['success' => false, 'message' => 'Informe a chave PIX']);
    exit();
}

if ($valor_saque < 10.00) {
    echo json_encode(['success' => false, 'message' => 'Valor mínimo de saque é R$ 10,00']);
    exit();
}

$conn = conectarDB();

// Verificar saldo atual
$stmt = $conn->prepare("SELECT saldo FROM usuarios WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if (!$user = $result->fetch_assoc()) {
    echo json_encode(['success' => false, 'message' => 'Usuário não encontrado']);
    exit();
}

$saldo_atual = $user['saldo'];

// Verificar se tem saldo suficiente
if ($saldo_atual < $valor_saque) {
    echo json_encode(['success' => false, 'message' => 'Saldo insuficiente']);
    exit();
}

// Descontar o valor do saque do saldo
$novo_saldo = $saldo_atual - $valor_saque;

// Iniciar transação
$conn->begin_transaction();

try {
    // Atualizar saldo
    $update_stmt = $conn->prepare("UPDATE usuarios SET saldo = ? WHERE id = ?");
    $update_stmt->bind_param("di", $novo_saldo, $user_id);
    $update_stmt->execute();
    
    // Registrar transação
    $trans_stmt = $conn->prepare("INSERT INTO transacoes (user_id, tipo, valor, saldo_anterior, saldo_atual, descricao) VALUES (?, ?, ?, ?, ?, ?)");
    $descricao = "Solicitação de saque - PIX: " . substr($chave_pix, 0, 20) . "...";
    $tipo_saque = 'saque';
    $trans_stmt->bind_param("isddds", $user_id, $tipo_saque, $valor_saque, $saldo_atual, $novo_saldo, $descricao);
    $trans_stmt->execute();
    
    // Criar solicitação de saque
    $solic_stmt = $conn->prepare("INSERT INTO solicitacoes_saque (user_id, valor, chave_pix, status) VALUES (?, ?, ?, 'pendente')");
    $solic_stmt->bind_param("ids", $user_id, $valor_saque, $chave_pix);
    $solic_stmt->execute();
    
    // Commit da transação
    $conn->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Solicitação de saque realizada com sucesso! Aguarde aprovação.',
        'novo_saldo' => number_format($novo_saldo, 2, ',', '.')
    ]);
    
} catch (Exception $e) {
    // Rollback em caso de erro
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => 'Erro ao processar saque']);
}

$stmt->close();
if (isset($update_stmt)) $update_stmt->close();
if (isset($trans_stmt)) $trans_stmt->close();
if (isset($solic_stmt)) $solic_stmt->close();
$conn->close();
?>
