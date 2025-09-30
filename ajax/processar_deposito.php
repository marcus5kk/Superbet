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
$valor_deposito = floatval($_POST['valor_deposito']);

// Validações
if ($valor_deposito <= 0) {
    echo json_encode(['success' => false, 'message' => 'Valor de depósito inválido']);
    exit();
}

if ($valor_deposito < 1.00) {
    echo json_encode(['success' => false, 'message' => 'Valor mínimo de depósito é R$ 1,00']);
    exit();
}

if ($valor_deposito > 1000.00) {
    echo json_encode(['success' => false, 'message' => 'Valor máximo de depósito é R$ 1.000,00']);
    exit();
}

// Credenciais do Mercado Pago (devem estar nas variáveis de ambiente/secrets)
$access_token = getenv('MERCADOPAGO_ACCESS_TOKEN') ?: 'APP_USR-4660471448018241-092619-f3615b2586e157d703dbd998d0ee5cb3-285950679';
$public_key = getenv('MERCADOPAGO_PUBLIC_KEY') ?: 'APP_USR-5389c390-724b-485e-b38a-4dd0b5ef580c';

// Obter dados do usuário
$conn = conectarDB();
$stmt = $conn->prepare("SELECT username, email FROM usuarios WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user) {
    echo json_encode(['success' => false, 'message' => 'Usuário não encontrado']);
    exit();
}

// Criar preferência de pagamento no Mercado Pago
$preference_data = [
    'items' => [
        [
            'title' => 'Depósito - ' . SITE_NAME,
            'description' => 'Depósito para conta de jogos',
            'quantity' => 1,
            'unit_price' => $valor_deposito,
            'currency_id' => 'BRL'
        ]
    ],
    'payer' => [
        'email' => $user['email'],
        'name' => $user['username']
    ],
    'payment_methods' => [
        'excluded_payment_methods' => [],
        'excluded_payment_types' => [],
        'installments' => 12,
        'default_installments' => 1
    ],
    'back_urls' => [
        'success' => SITE_URL . '/lobby.php?deposito=sucesso',
        'failure' => SITE_URL . '/lobby.php?deposito=erro',
        'pending' => SITE_URL . '/lobby.php?deposito=pendente'
    ],
    'auto_return' => 'approved',
    'external_reference' => 'deposito_' . $user_id . '_' . time(),
    'notification_url' => SITE_URL . '/ajax/webhook_mercadopago.php',
    'statement_descriptor' => 'SUPERBET'
];

// Fazer requisição para API do Mercado Pago
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, 'https://api.mercadopago.com/checkout/preferences');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($preference_data));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Bearer ' . $access_token,
    'Content-Type: application/json'
]);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($http_code == 201 && $response) {
    $preference = json_decode($response, true);
    
    if (isset($preference['init_point'])) {
        // Registrar tentativa de depósito
        $stmt = $conn->prepare("INSERT INTO transacoes (user_id, tipo, valor, saldo_anterior, saldo_atual, descricao) VALUES (?, ?, ?, ?, ?, ?)");
        $saldo_atual = obterSaldoUsuario($user_id);
        $descricao = "Tentativa de depósito via Mercado Pago - R$ " . number_format($valor_deposito, 2, ',', '.');
        $tipo = 'deposito_pendente';
        
        $stmt->bind_param("isddds", $user_id, $tipo, $valor_deposito, $saldo_atual, $saldo_atual, $descricao);
        $stmt->execute();
        
        echo json_encode([
            'success' => true,
            'payment_url' => $preference['init_point'],
            'preference_id' => $preference['id']
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Erro ao criar preferência de pagamento']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Erro ao conectar com Mercado Pago']);
}

$stmt->close();
$conn->close();
?>