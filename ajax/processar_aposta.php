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

// Verificação básica de CSRF (verifica se requisição vem do mesmo domínio)
if (!isset($_SERVER['HTTP_REFERER']) || 
    !str_contains($_SERVER['HTTP_REFERER'], $_SERVER['HTTP_HOST'])) {
    echo json_encode(['success' => false, 'message' => 'Requisição não autorizada']);
    exit();
}

$user_id = $_SESSION['user_id'];
$valor_aposta = floatval($_POST['valor_aposta']);
$jogo = $_POST['jogo'];

// Validações
if ($valor_aposta <= 0) {
    echo json_encode(['success' => false, 'message' => 'Valor de aposta inválido']);
    exit();
}

if ($jogo !== 'velha') {
    echo json_encode(['success' => false, 'message' => 'Jogo não suportado']);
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
if ($saldo_atual < $valor_aposta) {
    echo json_encode(['success' => false, 'message' => 'Saldo insuficiente']);
    exit();
}

// Descontar o valor da aposta
$novo_saldo = $saldo_atual - $valor_aposta;

// Atualizar saldo
$update_stmt = $conn->prepare("UPDATE usuarios SET saldo = ? WHERE id = ?");
$update_stmt->bind_param("di", $novo_saldo, $user_id);

if ($update_stmt->execute()) {
    // Registrar transação de aposta
    $trans_stmt = $conn->prepare("INSERT INTO transacoes (user_id, tipo, valor, saldo_anterior, saldo_atual, descricao) VALUES (?, ?, ?, ?, ?, ?)");
    $descricao = "Aposta no jogo da velha - R$ " . number_format($valor_aposta, 2, ',', '.');
    $tipo_aposta = 'aposta';
    $trans_stmt->bind_param("isddds", $user_id, $tipo_aposta, $valor_aposta, $saldo_atual, $novo_saldo, $descricao);
    $trans_stmt->execute();
    
    // Salvar aposta na sessão para o jogo
    $_SESSION['aposta_ativa'] = [
        'valor' => $valor_aposta,
        'jogo' => $jogo,
        'timestamp' => time()
    ];
    
    echo json_encode([
        'success' => true,
        'novo_saldo' => number_format($novo_saldo, 2, ',', '.'),
        'valor_aposta' => $valor_aposta
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Erro ao processar aposta']);
}

$stmt->close();
$update_stmt->close();
if (isset($trans_stmt)) $trans_stmt->close();
$conn->close();
?>