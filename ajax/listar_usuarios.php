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

// Buscar todos os usuários
$query = "
    SELECT 
        id,
        username,
        email,
        saldo,
        nivel,
        status,
        created_at,
        last_login
    FROM usuarios
    ORDER BY created_at DESC
";

$result = $conn->query($query);
$usuarios = [];

while ($row = $result->fetch_assoc()) {
    $usuarios[] = $row;
}

echo json_encode([
    'success' => true,
    'usuarios' => $usuarios
]);

$stmt->close();
$conn->close();
?>
