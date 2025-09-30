<?php
require_once '../config.php';

header('Content-Type: application/json');

// Verificar se usuário está logado e é admin
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Usuário não logado']);
    exit();
}

$conn = conectarDB();

// Verificar se é admin
$stmt = $conn->prepare("SELECT nivel FROM usuarios WHERE id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user || $user['nivel'] != 1) {
    echo json_encode(['success' => false, 'message' => 'Acesso negado']);
    exit();
}

// Buscar solicitações de saque
$query = "
    SELECT 
        s.id,
        s.valor,
        s.chave_pix,
        s.status,
        s.created_at,
        s.updated_at,
        u.username,
        u.email
    FROM solicitacoes_saque s
    INNER JOIN usuarios u ON s.user_id = u.id
    ORDER BY 
        CASE s.status 
            WHEN 'pendente' THEN 1 
            WHEN 'concluida' THEN 2 
            WHEN 'cancelada' THEN 3 
        END,
        s.created_at DESC
";

$result = $conn->query($query);
$solicitacoes = [];

while ($row = $result->fetch_assoc()) {
    $solicitacoes[] = $row;
}

echo json_encode([
    'success' => true,
    'solicitacoes' => $solicitacoes
]);

$stmt->close();
$conn->close();
?>
