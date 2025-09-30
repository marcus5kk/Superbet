<?php
require_once 'config.php';
verificarLogin();

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$saldo = obterSaldoUsuario($user_id);

// Buscar nível do usuário para ajustar dificuldade
$conn = conectarDB();
$stmt = $conn->prepare("SELECT nivel FROM usuarios WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user_data = $result->fetch_assoc();
$user_nivel = $user_data['nivel'] ?? 2;
$stmt->close();
$conn->close();

// Limpar jogo se solicitado
if (isset($_GET['limpar_jogo'])) {
    unset($_SESSION['jogo_velha']);
    exit(); // Retorna sucesso para AJAX
}

// Verificar se há aposta ativa
if (!isset($_SESSION['aposta_ativa'])) {
    // Se não há aposta, redirecionar para o lobby
    header('Location: lobby.php');
    exit();
}

$aposta_ativa = $_SESSION['aposta_ativa'];
$valor_aposta = $aposta_ativa['valor'];

// Verificar se há nova aposta e resetar jogo se necessário
if (isset($_SESSION['aposta_ativa'])) {
    $aposta_timestamp = $_SESSION['aposta_ativa']['timestamp'];
    
    // Se não existe jogo, jogo está finalizado, ou é uma aposta nova
    if (!isset($_SESSION['jogo_velha']) || 
        $_SESSION['jogo_velha']['status'] != 'jogando' ||
        !isset($_SESSION['jogo_velha']['aposta_timestamp']) ||
        $_SESSION['jogo_velha']['aposta_timestamp'] != $aposta_timestamp) {
        
        $_SESSION['jogo_velha'] = [
            'tabuleiro' => array_fill(0, 9, ''),
            'jogador_atual' => 'X',
            'status' => 'jogando',
            'vencedor' => null,
            'aposta_timestamp' => $aposta_timestamp
        ];
    }
}

// Funções do jogo
function verificarResultado($tabuleiro) {
    // Combinações vencedoras
    $combinacoes = [
        [0, 1, 2], [3, 4, 5], [6, 7, 8], // Horizontais
        [0, 3, 6], [1, 4, 7], [2, 5, 8], // Verticais
        [0, 4, 8], [2, 4, 6] // Diagonais
    ];
    
    // Verificar vitória
    foreach ($combinacoes as $combo) {
        if ($tabuleiro[$combo[0]] != '' && 
            $tabuleiro[$combo[0]] == $tabuleiro[$combo[1]] && 
            $tabuleiro[$combo[1]] == $tabuleiro[$combo[2]]) {
            return [
                'fim' => true,
                'status' => 'vitoria',
                'vencedor' => $tabuleiro[$combo[0]]
            ];
        }
    }
    
    // Verificar empate
    if (!in_array('', $tabuleiro)) {
        return [
            'fim' => true,
            'status' => 'empate',
            'vencedor' => null
        ];
    }
    
    return ['fim' => false];
}

// IA Fácil - para afiliados (nível 3)
function jogadaMaquinaFacil($tabuleiro) {
    // IA simples - procura primeira posição vazia
    $posicoes_vazias = [];
    for ($i = 0; $i < 9; $i++) {
        if ($tabuleiro[$i] == '') {
            $posicoes_vazias[] = $i;
        }
    }
    
    if (empty($posicoes_vazias)) {
        return null;
    }
    
    // Estratégia simples: tentar ganhar, bloquear jogador, ou jogada aleatória
    $combinacoes = [
        [0, 1, 2], [3, 4, 5], [6, 7, 8],
        [0, 3, 6], [1, 4, 7], [2, 5, 8],
        [0, 4, 8], [2, 4, 6]
    ];
    
    // Tentar ganhar
    foreach ($combinacoes as $combo) {
        $count_o = 0;
        $count_vazio = 0;
        $posicao_vazia = null;
        
        foreach ($combo as $pos) {
            if ($tabuleiro[$pos] == 'O') $count_o++;
            if ($tabuleiro[$pos] == '') {
                $count_vazio++;
                $posicao_vazia = $pos;
            }
        }
        
        if ($count_o == 2 && $count_vazio == 1) {
            return $posicao_vazia;
        }
    }
    
    // Tentar bloquear jogador
    foreach ($combinacoes as $combo) {
        $count_x = 0;
        $count_vazio = 0;
        $posicao_vazia = null;
        
        foreach ($combo as $pos) {
            if ($tabuleiro[$pos] == 'X') $count_x++;
            if ($tabuleiro[$pos] == '') {
                $count_vazio++;
                $posicao_vazia = $pos;
            }
        }
        
        if ($count_x == 2 && $count_vazio == 1) {
            return $posicao_vazia;
        }
    }
    
    // Jogada aleatória
    return $posicoes_vazias[array_rand($posicoes_vazias)];
}

// IA Difícil - para usuários normais (nível 2) - Algoritmo Minimax
function jogadaMaquinaDificil($tabuleiro) {
    // Minimax: sempre força empate ou vitória
    
    // Primeiro movimento: escolher centro ou canto estratégico
    $posicoes_vazias = [];
    for ($i = 0; $i < 9; $i++) {
        if ($tabuleiro[$i] == '') {
            $posicoes_vazias[] = $i;
        }
    }
    
    if (count($posicoes_vazias) == 9) {
        // Primeiro movimento: centro ou canto
        return rand(0, 1) == 0 ? 4 : [0, 2, 6, 8][rand(0, 3)];
    }
    
    // Combinações vencedoras
    $combinacoes = [
        [0, 1, 2], [3, 4, 5], [6, 7, 8],
        [0, 3, 6], [1, 4, 7], [2, 5, 8],
        [0, 4, 8], [2, 4, 6]
    ];
    
    // 1. Tentar vencer
    foreach ($combinacoes as $combo) {
        $count_o = 0;
        $posicao_vazia = null;
        
        foreach ($combo as $pos) {
            if ($tabuleiro[$pos] == 'O') $count_o++;
            if ($tabuleiro[$pos] == '') $posicao_vazia = $pos;
        }
        
        if ($count_o == 2 && $posicao_vazia !== null) {
            return $posicao_vazia;
        }
    }
    
    // 2. SEMPRE bloquear jogador
    foreach ($combinacoes as $combo) {
        $count_x = 0;
        $posicao_vazia = null;
        
        foreach ($combo as $pos) {
            if ($tabuleiro[$pos] == 'X') $count_x++;
            if ($tabuleiro[$pos] == '') $posicao_vazia = $pos;
        }
        
        if ($count_x == 2 && $posicao_vazia !== null) {
            return $posicao_vazia;
        }
    }
    
    // 3. Pegar centro se disponível
    if ($tabuleiro[4] == '') {
        return 4;
    }
    
    // 4. Estratégia de cantos opostos
    if ($tabuleiro[0] == 'X' && $tabuleiro[8] == '') return 8;
    if ($tabuleiro[8] == 'X' && $tabuleiro[0] == '') return 0;
    if ($tabuleiro[2] == 'X' && $tabuleiro[6] == '') return 6;
    if ($tabuleiro[6] == 'X' && $tabuleiro[2] == '') return 2;
    
    // 5. Pegar qualquer canto vazio
    $cantos = [0, 2, 6, 8];
    foreach ($cantos as $canto) {
        if ($tabuleiro[$canto] == '') {
            return $canto;
        }
    }
    
    // 6. Pegar qualquer posição vazia (bordas)
    $bordas = [1, 3, 5, 7];
    foreach ($bordas as $borda) {
        if ($tabuleiro[$borda] == '') {
            return $borda;
        }
    }
    
    // 7. Última opção: primeira vazia
    return $posicoes_vazias[0] ?? null;
}

// Função principal que escolhe qual IA usar
function jogadaMaquina($tabuleiro, $user_nivel = 2) {
    if ($user_nivel == 3) {
        // Afiliado: IA fácil
        return jogadaMaquinaFacil($tabuleiro);
    } else {
        // Usuário normal (nível 2): IA difícil
        return jogadaMaquinaDificil($tabuleiro);
    }
}

function registrarPartida($user_id, $vencedor) {
    $conn = conectarDB();
    
    $resultado = 'empate';
    if ($vencedor == 'X') $resultado = 'vitoria';
    if ($vencedor == 'O') $resultado = 'derrota';
    
    $valor_aposta = $_SESSION['aposta_ativa']['valor'];
    $valor_ganho = 0;
    
    // Calcular valor ganho
    if ($resultado == 'vitoria') {
        $valor_ganho = $valor_aposta * 2;
    } elseif ($resultado == 'empate') {
        $valor_ganho = $valor_aposta;
    }
    
    $stmt = $conn->prepare("INSERT INTO historico_partidas (user_id, jogo_id, resultado, valor_apostado, valor_ganho) VALUES (?, 1, ?, ?, ?)");
    $stmt->bind_param("isdd", $user_id, $resultado, $valor_aposta, $valor_ganho);
    $stmt->execute();
    $stmt->close();
    $conn->close();
}

function processarResultadoFinanceiro($user_id, $resultado) {
    if (!isset($_SESSION['aposta_ativa'])) {
        return false;
    }
    
    $valor_aposta = $_SESSION['aposta_ativa']['valor'];
    $conn = conectarDB();
    
    // Obter saldo atual
    $stmt = $conn->prepare("SELECT saldo FROM usuarios WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $saldo_atual = $user['saldo'];
    
    $valor_transacao = 0;
    $tipo_transacao = '';
    $descricao = '';
    $novo_saldo = $saldo_atual;
    
    switch ($resultado) {
        case 'vitoria':
            $valor_transacao = $valor_aposta * 2;
            $novo_saldo = $saldo_atual + $valor_transacao;
            $tipo_transacao = 'ganho';
            $descricao = "Vitória no jogo da velha - Ganhou R$ " . number_format($valor_transacao, 2, ',', '.');
            break;
            
        case 'empate':
            $valor_transacao = $valor_aposta;
            $novo_saldo = $saldo_atual + $valor_transacao;
            $tipo_transacao = 'ganho';
            $descricao = "Empate no jogo da velha - Valor devolvido R$ " . number_format($valor_transacao, 2, ',', '.');
            break;
            
        case 'derrota':
            $valor_transacao = 0;
            $novo_saldo = $saldo_atual;
            break;
    }
    
    // Atualizar saldo se necessário
    if ($valor_transacao > 0) {
        $update_stmt = $conn->prepare("UPDATE usuarios SET saldo = ? WHERE id = ?");
        $update_stmt->bind_param("di", $novo_saldo, $user_id);
        $update_stmt->execute();
        
        // Registrar transação de ganho
        $trans_stmt = $conn->prepare("INSERT INTO transacoes (user_id, tipo, valor, saldo_anterior, saldo_atual, descricao) VALUES (?, ?, ?, ?, ?, ?)");
        $trans_stmt->bind_param("isddds", $user_id, $tipo_transacao, $valor_transacao, $saldo_atual, $novo_saldo, $descricao);
        $trans_stmt->execute();
        $trans_stmt->close();
        $update_stmt->close();
    }
    
    // Salvar resultado na sessão para o frontend
    $_SESSION['resultado_processado'] = [
        'resultado' => $resultado,
        'valor_ganho' => $valor_transacao,
        'novo_saldo' => $novo_saldo,
        'descricao' => $descricao
    ];
    
    // Limpar aposta ativa
    unset($_SESSION['aposta_ativa']);
    
    $stmt->close();
    $conn->close();
    return true;
}

// A inicialização do jogo agora é feita acima, baseada no timestamp da aposta

$jogo = $_SESSION['jogo_velha'];

// Processar jogada
if (isset($_POST['acao']) && $_POST['acao'] == 'jogar' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $posicao = (int)$_POST['posicao'];
    
    if ($jogo['status'] == 'jogando' && $jogo['tabuleiro'][$posicao] == '' && $jogo['jogador_atual'] == 'X') {
        // Jogada do usuário
        $_SESSION['jogo_velha']['tabuleiro'][$posicao] = 'X';
        
        // Verificar vitória ou empate
        $resultado = verificarResultado($_SESSION['jogo_velha']['tabuleiro']);
        
        if ($resultado['fim']) {
            $_SESSION['jogo_velha']['status'] = $resultado['status'];
            $_SESSION['jogo_velha']['vencedor'] = $resultado['vencedor'];
            
            // Registrar partida no histórico
            registrarPartida($user_id, $resultado['vencedor']);
            
            // Processar resultado financeiro DIRETAMENTE no servidor
            $resultado_financeiro = 'derrota';
            if ($resultado['vencedor'] == 'X') $resultado_financeiro = 'vitoria';
            elseif ($resultado['vencedor'] == null) $resultado_financeiro = 'empate';
            else $resultado_financeiro = 'derrota';
            
            // Processar transação financeira imediatamente
            processarResultadoFinanceiro($user_id, $resultado_financeiro);
        } else {
            // Jogada da máquina (usando nível do usuário para dificuldade)
            $posicao_maquina = jogadaMaquina($_SESSION['jogo_velha']['tabuleiro'], $user_nivel);
            if ($posicao_maquina !== null) {
                $_SESSION['jogo_velha']['tabuleiro'][$posicao_maquina] = 'O';
                
                // Verificar vitória ou empate após jogada da máquina
                $resultado = verificarResultado($_SESSION['jogo_velha']['tabuleiro']);
                
                if ($resultado['fim']) {
                    $_SESSION['jogo_velha']['status'] = $resultado['status'];
                    $_SESSION['jogo_velha']['vencedor'] = $resultado['vencedor'];
                    
                    // Registrar partida no histórico
                    registrarPartida($user_id, $resultado['vencedor']);
                    
                    // Processar resultado financeiro DIRETAMENTE no servidor
                    $resultado_financeiro = 'derrota';
                    if ($resultado['vencedor'] == 'X') $resultado_financeiro = 'vitoria';
                    elseif ($resultado['vencedor'] == null) $resultado_financeiro = 'empate';
                    else $resultado_financeiro = 'derrota';
                    
                    // Processar transação financeira imediatamente
                    processarResultadoFinanceiro($user_id, $resultado_financeiro);
                }
            }
        }
        
        $jogo = $_SESSION['jogo_velha'];
    }
    
    // Retornar JSON para AJAX
    header('Content-Type: application/json');
    // Incluir dados do resultado processado se disponível
    $resultado_processado = isset($_SESSION['resultado_processado']) ? $_SESSION['resultado_processado'] : null;
    if ($resultado_processado) {
        unset($_SESSION['resultado_processado']); // Limpar após enviar
    }
    
    echo json_encode([
        'success' => true,
        'tabuleiro' => $jogo['tabuleiro'],
        'status' => $jogo['status'],
        'vencedor' => $jogo['vencedor'],
        'resultado_financeiro' => isset($resultado_financeiro) ? $resultado_financeiro : null,
        'resultado_processado' => $resultado_processado
    ]);
    exit();
}

// Reiniciar jogo
if (isset($_GET['reiniciar'])) {
    $_SESSION['jogo_velha'] = [
        'tabuleiro' => array_fill(0, 9, ''),
        'jogador_atual' => 'X',
        'status' => 'jogando',
        'vencedor' => null
    ];
    $jogo = $_SESSION['jogo_velha'];
}

?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?> - Jogo da Velha</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: url('img/fundo.jpg') no-repeat center center fixed;
            background-size: cover;
            background-color: #f0f0f0;
            min-height: 100vh;
            font-family: 'Arial', sans-serif;
            position: relative;
        }
        
        .navbar {
            background: rgba(255, 255, 255, 0.95) !important;
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .game-container {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            backdrop-filter: blur(10px);
            padding: 30px;
            margin: 20px 0;
        }
        
        .tabuleiro {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 5px;
            max-width: 300px;
            margin: 20px auto;
            background: #333;
            padding: 5px;
            border-radius: 10px;
        }
        
        .celula {
            aspect-ratio: 1;
            background: white;
            border: none;
            font-size: 2rem;
            font-weight: bold;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .celula:hover:empty {
            background: #f0f0f0;
        }
        
        .celula.x {
            color: #e74c3c;
        }
        
        .celula.o {
            color: #3498db;
        }
        
        .status-jogo {
            text-align: center;
            margin: 20px 0;
            padding: 15px;
            border-radius: 10px;
            font-weight: bold;
        }
        
        .status-jogando {
            background: #d4edda;
            color: #155724;
        }
        
        .status-vitoria {
            background: #d1ecf1;
            color: #0c5460;
        }
        
        .status-derrota {
            background: #f8d7da;
            color: #721c24;
        }
        
        .status-empate {
            background: #fff3cd;
            color: #856404;
        }
        
        .btn-primary {
            background: linear-gradient(45deg, #0f4c3a, #083d30);
            border: none;
            border-radius: 25px;
            padding: 10px 25px;
        }
        
        .btn-secondary {
            border-radius: 25px;
            padding: 10px 25px;
        }
        
        @media (max-width: 768px) {
            .game-container {
                margin: 10px;
                padding: 20px;
            }
            
            .tabuleiro {
                max-width: 250px;
            }
            
            .celula {
                font-size: 1.5rem;
            }
        }
        
        .footer {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-top: 1px solid rgba(255, 255, 255, 0.2);
            padding: 20px 0;
            margin-top: 40px;
            text-align: center;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-light">
        <div class="container">
            <a class="navbar-brand fw-bold" href="lobby.php">
                <i class="fas fa-gamepad me-2"></i><?php echo SITE_NAME; ?>
            </a>
            
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3">
                    <i class="fas fa-user me-1"></i>Olá, <strong><?php echo htmlspecialchars($username); ?></strong>
                    <span class="badge bg-success ms-2" id="saldo-badge">R$ <?php echo number_format($saldo, 2, ',', '.'); ?></span>
                </span>
                <a href="?logout=1" class="btn btn-outline-danger btn-sm">
                    <i class="fas fa-sign-out-alt me-1"></i>Sair
                </a>
            </div>
        </div>
    </nav>
    
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="game-container">
                    <div class="text-center mb-4">
                        <h2><i class="fas fa-hashtag me-2"></i>Jogo da Velha</h2>
                        <p class="text-muted">Você (X) vs Máquina (O)</p>
                        
                        <div class="alert alert-warning">
                            <i class="fas fa-coins me-2"></i>
                            <strong>Aposta Ativa:</strong> <span id="valor-aposta-ativa">R$ <?php echo number_format($valor_aposta, 2, ',', '.'); ?></span>
                        </div>
                        
                        <div class="d-flex justify-content-center gap-3 mb-3">
                            <a href="lobby.php?limpar_velha=1" class="btn btn-secondary">
                                <i class="fas fa-arrow-left me-2"></i>Voltar ao Lobby
                            </a>
                            <button id="btn-novo-jogo" class="btn btn-primary" onclick="abrirModalAposta()" style="display: none;">
                                <i class="fas fa-redo me-2"></i>Nova Aposta
                            </button>
                        </div>
                    </div>
                    
                    <!-- Status do Jogo -->
                    <div id="status-jogo" class="status-jogo">
                        <?php if ($jogo['status'] == 'jogando'): ?>
                            <div class="status-jogando">
                                <i class="fas fa-play me-2"></i>Sua vez! Clique em uma casa vazia.
                            </div>
                        <?php elseif ($jogo['status'] == 'vitoria'): ?>
                            <?php if ($jogo['vencedor'] == 'X'): ?>
                                <div class="status-vitoria">
                                    <i class="fas fa-trophy me-2"></i>Parabéns! Você venceu!
                                </div>
                            <?php else: ?>
                                <div class="status-derrota">
                                    <i class="fas fa-times me-2"></i>A máquina venceu! Tente novamente.
                                </div>
                            <?php endif; ?>
                        <?php elseif ($jogo['status'] == 'empate'): ?>
                            <div class="status-empate">
                                <i class="fas fa-handshake me-2"></i>Empate! Jogo equilibrado.
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Tabuleiro -->
                    <div class="tabuleiro" id="tabuleiro">
                        <?php for ($i = 0; $i < 9; $i++): ?>
                            <button class="celula <?php echo strtolower($jogo['tabuleiro'][$i]); ?>" 
                                    data-posicao="<?php echo $i; ?>"
                                    onclick="jogar(<?php echo $i; ?>)"
                                    <?php echo ($jogo['status'] != 'jogando' || $jogo['tabuleiro'][$i] != '') ? 'disabled' : ''; ?>>
                                <?php echo $jogo['tabuleiro'][$i]; ?>
                            </button>
                        <?php endfor; ?>
                    </div>
                    
                    <!-- Estatísticas -->
                    <div class="row text-center mt-4">
                        <div class="col-4">
                            <div class="card">
                                <div class="card-body">
                                    <h5 class="card-title">Vitórias</h5>
                                    <p class="card-text" id="vitorias">-</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="card">
                                <div class="card-body">
                                    <h5 class="card-title">Derrotas</h5>
                                    <p class="card-text" id="derrotas">-</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="card">
                                <div class="card-body">
                                    <h5 class="card-title">Empates</h5>
                                    <p class="card-text" id="empates">-</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal para Nova Aposta -->
    <div class="modal fade" id="modalNovaAposta" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-coins me-2"></i>Nova Aposta - Jogo da Velha
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Valor da Aposta</label>
                        <div class="input-group">
                            <span class="input-group-text">R$</span>
                            <input type="number" class="form-control" id="nova-valor-aposta" 
                                   placeholder="0,00" min="0.01" step="0.01" max="<?php echo $saldo; ?>">
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-6">
                            <button type="button" class="btn btn-outline-primary btn-sm w-100" 
                                    onclick="$('#nova-valor-aposta').val('1.00')">R$ 1,00</button>
                        </div>
                        <div class="col-6">
                            <button type="button" class="btn btn-outline-primary btn-sm w-100" 
                                    onclick="$('#nova-valor-aposta').val('5.00')">R$ 5,00</button>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-6">
                            <button type="button" class="btn btn-outline-primary btn-sm w-100" 
                                    onclick="$('#nova-valor-aposta').val('10.00')">R$ 10,00</button>
                        </div>
                        <div class="col-6">
                            <button type="button" class="btn btn-outline-primary btn-sm w-100" 
                                    onclick="$('#nova-valor-aposta').val('25.00')">R$ 25,00</button>
                        </div>
                    </div>
                    <div class="alert alert-info">
                        <small>
                            <i class="fas fa-info-circle me-1"></i>
                            <strong>Regras:</strong><br>
                            • Vitória: Ganhe o dobro do valor apostado<br>
                            • Derrota: Perde o valor apostado<br>
                            • Empate: Valor apostado é devolvido
                        </small>
                    </div>
                    <small class="text-muted">Saldo disponível: R$ <span id="saldo-disponivel"><?php echo number_format($saldo, 2, ',', '.'); ?></span></small>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" onclick="processarNovaAposta()">
                        <i class="fas fa-play me-2"></i>Iniciar Nova Partida
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        function jogar(posicao) {
            if ($('.celula[data-posicao="' + posicao + '"]').text().trim() !== '') {
                return;
            }
            
            $.ajax({
                url: 'velha.php',
                type: 'POST',
                data: {
                    acao: 'jogar',
                    posicao: posicao
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        // Atualizar tabuleiro
                        for (let i = 0; i < 9; i++) {
                            const celula = $('.celula[data-posicao="' + i + '"]');
                            celula.text(response.tabuleiro[i]);
                            celula.removeClass('x o');
                            if (response.tabuleiro[i]) {
                                celula.addClass(response.tabuleiro[i].toLowerCase());
                            }
                        }
                        
                        // Atualizar status
                        let statusHtml = '';
                        if (response.status === 'jogando') {
                            statusHtml = '<div class="status-jogando"><i class="fas fa-play me-2"></i>Sua vez! Clique em uma casa vazia.</div>';
                        } else if (response.status === 'vitoria') {
                            if (response.vencedor === 'X') {
                                statusHtml = '<div class="status-vitoria"><i class="fas fa-trophy me-2"></i>Parabéns! Você venceu!</div>';
                            } else {
                                statusHtml = '<div class="status-derrota"><i class="fas fa-times me-2"></i>A máquina venceu! Tente novamente.</div>';
                            }
                            $('.celula').prop('disabled', true);
                            $('#btn-novo-jogo').show();
                            
                            // Mostrar resultado financeiro já processado
                            if (response.resultado_processado) {
                                mostrarResultadoFinanceiro(response.resultado_processado);
                                // Atualizar saldo no badge
                                atualizarSaldoBadge(response.resultado_processado.novo_saldo);
                            }
                            
                            // Garantir atualização do saldo via AJAX como fallback
                            setTimeout(function() {
                                atualizarSaldo();
                            }, 500);
                        } else if (response.status === 'empate') {
                            statusHtml = '<div class="status-empate"><i class="fas fa-handshake me-2"></i>Empate! Jogo equilibrado.</div>';
                            $('.celula').prop('disabled', true);
                            $('#btn-novo-jogo').show();
                            
                            // Mostrar resultado financeiro já processado
                            if (response.resultado_processado) {
                                mostrarResultadoFinanceiro(response.resultado_processado);
                                // Atualizar saldo no badge
                                atualizarSaldoBadge(response.resultado_processado.novo_saldo);
                            }
                            
                            // Garantir atualização do saldo via AJAX como fallback
                            setTimeout(function() {
                                atualizarSaldo();
                            }, 500);
                        }
                        
                        $('#status-jogo').html(statusHtml);
                        
                        // Desabilitar células ocupadas
                        $('.celula').each(function() {
                            if ($(this).text().trim() !== '') {
                                $(this).prop('disabled', true);
                            }
                        });
                    }
                },
                error: function() {
                    alert('Erro ao processar jogada. Tente novamente.');
                }
            });
        }
        
        // Carregar estatísticas
        function carregarEstatisticas() {
            $.ajax({
                url: 'ajax/estatisticas_velha.php',
                type: 'GET',
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        $('#vitorias').text(response.vitorias);
                        $('#derrotas').text(response.derrotas);
                        $('#empates').text(response.empates);
                    }
                }
            });
        }
        
        // Mostrar resultado financeiro já processado pelo servidor
        function mostrarResultadoFinanceiro(resultadoProcessado) {
            console.log('Resultado processado:', resultadoProcessado);
            
            let mensagem = '';
            if (resultadoProcessado.resultado === 'vitoria') {
                mensagem = 'Parabéns! Você ganhou R$ ' + resultadoProcessado.valor_ganho.toFixed(2).replace('.', ',') + '!';
            } else if (resultadoProcessado.resultado === 'empate') {
                mensagem = 'Empate! Seu valor de R$ ' + resultadoProcessado.valor_ganho.toFixed(2).replace('.', ',') + ' foi devolvido.';
            } else {
                mensagem = 'Você perdeu sua aposta. Tente novamente!';
            }
            
            // Mostrar notificação
            alert(mensagem);
            
            // Forçar atualização do saldo no badge
            if (resultadoProcessado.novo_saldo) {
                atualizarSaldoBadge(resultadoProcessado.novo_saldo);
                console.log('Novo saldo definido:', resultadoProcessado.novo_saldo);
            }
        }
        
        // Função para abrir modal de nova aposta
        function abrirModalAposta() {
            // Atualizar saldo disponível no modal
            $.ajax({
                url: 'ajax/atualizar_saldo.php',
                type: 'GET',
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        $('#saldo-disponivel').text(response.saldo);
                        $('#nova-valor-aposta').attr('max', parseFloat(response.saldo.replace(',', '.')));
                    }
                }
            });
            $('#modalNovaAposta').modal('show');
        }
        
        // Função para processar nova aposta
        function processarNovaAposta() {
            const valorAposta = parseFloat($('#nova-valor-aposta').val());
            const saldoAtual = parseFloat($('#saldo-disponivel').text().replace('.', '').replace(',', '.'));
            
            if (!valorAposta || valorAposta <= 0) {
                alert('Digite um valor de aposta válido!');
                return;
            }
            
            if (valorAposta > saldoAtual) {
                alert('Saldo insuficiente para esta aposta!');
                return;
            }
            
            // Processar nova aposta usando endpoint específico
            $.ajax({
                url: 'ajax/nova_aposta_velha.php',
                type: 'POST',
                data: {
                    valor_aposta: valorAposta
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        // Fechar modal
                        $('#modalNovaAposta').modal('hide');
                        
                        // Resetar tabuleiro na tela
                        resetarTabuleiroTela(response.tabuleiro);
                        
                        // Atualizar valor da aposta na tela
                        $('#valor-aposta-ativa').text('R$ ' + response.valor_aposta.toFixed(2).replace('.', ','));
                        
                        // Atualizar saldo no badge
                        $('#saldo-badge').text('R$ ' + response.novo_saldo);
                        
                        // Atualizar status do jogo
                        $('#status-jogo').html('<div class="status-jogando"><i class="fas fa-play me-2"></i>Sua vez! Clique em uma casa vazia.</div>');
                        
                        // Esconder botão de nova aposta
                        $('#btn-novo-jogo').hide();
                        
                        // Recarregar estatísticas
                        carregarEstatisticas();
                        
                        alert('Nova aposta realizada! Boa sorte!');
                    } else {
                        alert(response.message || 'Erro ao processar aposta!');
                    }
                },
                error: function(xhr, status, error) {
                    alert('Erro ao processar aposta. Tente novamente.');
                }
            });
        }
        
        // Função para resetar tabuleiro na tela
        function resetarTabuleiroTela(tabuleiro) {
            for (let i = 0; i < 9; i++) {
                const celula = $('.celula[data-posicao="' + i + '"]');
                celula.text(tabuleiro[i]);
                celula.removeClass('x o');
                celula.prop('disabled', false);
                if (tabuleiro[i]) {
                    celula.addClass(tabuleiro[i].toLowerCase());
                }
            }
        }
        
        // Função para atualizar saldo no badge
        function atualizarSaldoBadge(novoSaldo) {
            let saldoFormatado;
            if (typeof novoSaldo === 'number') {
                saldoFormatado = 'R$ ' + novoSaldo.toFixed(2).replace('.', ',');
            } else {
                saldoFormatado = 'R$ ' + novoSaldo;
            }
            $('#saldo-badge').text(saldoFormatado);
            console.log('Saldo atualizado para: ' + saldoFormatado);
        }
        
        // Função para atualizar saldo em tempo real
        function atualizarSaldo() {
            $.ajax({
                url: 'ajax/atualizar_saldo.php',
                type: 'GET',
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        $('#saldo-badge').text('R$ ' + response.saldo);
                    }
                },
                error: function() {
                    console.log('Erro ao atualizar saldo');
                }
            });
        }
        
        // Carregar estatísticas ao carregar a página
        $(document).ready(function() {
            carregarEstatisticas();
            
            // Atualizar saldo a cada 30 segundos
            setInterval(atualizarSaldo, 30000);
        });
    </script>
    
    <!-- Rodapé -->
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-md-6 text-start">
                    <span class="text-muted">Desenvolvido por 
                        <a href="https://www.mvsites.com.br" target="_blank" class="text-decoration-none" style="color: #0f4c3a; font-weight: bold;">
                            MV Sites
                        </a>
                    </span>
                </div>
                <div class="col-md-6 text-end">
                    <span class="text-muted">2025 SuperBet - Todos os direitos reservados.</span>
                </div>
            </div>
        </div>
    </footer>
</body>
</html>