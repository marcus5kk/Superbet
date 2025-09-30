<?php
require_once '../config.php';

header('Content-Type: application/json');

// Verificar se usuário está logado
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Usuário não logado']);
    exit();
}

$user_id = $_SESSION['user_id'];

$conn = conectarDB();

// Obter estatísticas do jogo da velha
$stmt = $conn->prepare("
    SELECT 
        COUNT(CASE WHEN resultado = 'vitoria' THEN 1 END) as vitorias,
        COUNT(CASE WHEN resultado = 'derrota' THEN 1 END) as derrotas,
        COUNT(CASE WHEN resultado = 'empate' THEN 1 END) as empates
    FROM historico_partidas 
    WHERE user_id = ? AND jogo_id = 1
");

$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    echo json_encode([
        'success' => true,
        'vitorias' => (int)$row['vitorias'],
        'derrotas' => (int)$row['derrotas'],
        'empates' => (int)$row['empates']
    ]);
} else {
    echo json_encode([
        'success' => true,
        'vitorias' => 0,
        'derrotas' => 0,
        'empates' => 0
    ]);
}

$stmt->close();
$conn->close();
?>