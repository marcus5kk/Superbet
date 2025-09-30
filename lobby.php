<?php
require_once 'config.php';
verificarLogin();

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$saldo = obterSaldoUsuario($user_id);

// Limpar sessão do jogo da velha se solicitado
if (isset($_GET['limpar_velha'])) {
    unset($_SESSION['jogo_velha']);
    unset($_SESSION['aposta_ativa']);
}

// Processar logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: index.php');
    exit();
}

// Obter lista de jogos
$conn = conectarDB();
$jogos_query = "SELECT * FROM jogos ORDER BY id";
$jogos_result = $conn->query($jogos_query);
$conn->close();
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?> - Lobby</title>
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
        
        .main-content {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            backdrop-filter: blur(10px);
            margin: 20px 0;
        }
        
        .user-info {
            background: linear-gradient(45deg, #0f4c3a, #083d30);
            color: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 30px;
        }
        
        .saldo-display {
            font-size: 1.5rem;
            font-weight: bold;
        }
        
        .game-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            transition: all 0.3s ease;
            border: 1px solid #eee;
            height: 200px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
        }
        
        .game-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
        }
        
        .game-card.ativo {
            cursor: pointer;
        }
        
        .game-card.manutencao {
            opacity: 0.6;
            background: #f8f9fa;
        }
        
        .game-icon {
            font-size: 3rem;
            margin-bottom: 15px;
            color: #0f4c3a;
        }
        
        .game-card.manutencao .game-icon {
            color: #6c757d;
        }
        
        .btn-primary {
            background: linear-gradient(45deg, #0f4c3a, #083d30);
            border: none;
            border-radius: 25px;
            padding: 8px 20px;
        }
        
        .btn-outline-primary {
            border: 2px solid #0f4c3a;
            color: #0f4c3a;
            border-radius: 25px;
            padding: 8px 20px;
        }
        
        .btn-outline-primary:hover {
            background: #0f4c3a;
            color: white;
        }
        
        .balance-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }
        
        @media (max-width: 768px) {
            .main-content {
                margin: 10px;
            }
            
            .balance-actions {
                flex-direction: column;
            }
            
            .game-card {
                height: 150px;
            }
            
            .game-icon {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-light">
        <div class="container">
            <a class="navbar-brand fw-bold" href="#">
                <i class="fas fa-gamepad me-2"></i><?php echo SITE_NAME; ?>
            </a>
            
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3">
                    <i class="fas fa-user me-1"></i>Olá, <strong><?php echo htmlspecialchars($username); ?></strong>
                </span>
                <a href="?logout=1" class="btn btn-outline-danger btn-sm">
                    <i class="fas fa-sign-out-alt me-1"></i>Sair
                </a>
            </div>
        </div>
    </nav>
    
    <div class="container">
        <div class="main-content p-4">
            <!-- Informações do Usuário -->
            <div class="user-info">
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <h4><i class="fas fa-wallet me-2"></i>Meu Saldo</h4>
                        <div class="saldo-display" id="saldo-display">
                            R$ <?php echo number_format($saldo, 2, ',', '.'); ?>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="balance-actions">
                            <button class="btn btn-light flex-fill" onclick="depositar()">
                                <i class="fas fa-plus me-2"></i>Depositar
                            </button>
                            <button class="btn btn-outline-light flex-fill" onclick="sacar()">
                                <i class="fas fa-minus me-2"></i>Sacar
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Título dos Jogos -->
            <h3 class="mb-4">
                <i class="fas fa-gamepad me-2"></i>Jogos Disponíveis
            </h3>
            
            <!-- Grid de Jogos -->
            <div class="row">
                <?php
                $game_icons = [
                    'Jogo da Velha' => 'fas fa-hashtag',
                    'Roleta' => 'fas fa-circle-notch',
                    'BlackJack' => 'fas fa-spade',
                    'Jogo da Memória' => 'fas fa-brain',
                    'Cara ou Coroa' => 'fas fa-coins',
                    'Pedra Papel Tesoura' => 'fas fa-hand-rock'
                ];
                
                while ($jogo = $jogos_result->fetch_assoc()): 
                    $icon = isset($game_icons[$jogo['nome']]) ? $game_icons[$jogo['nome']] : 'fas fa-gamepad';
                    $onclick = ($jogo['status'] == 'ativo' && $jogo['nome'] == 'Jogo da Velha') ? 
                              "onclick=\"jogar('{$jogo['arquivo']}')\""  : '';
                ?>
                <div class="col-md-4 col-sm-6">
                    <div class="game-card <?php echo $jogo['status']; ?>" <?php echo $onclick; ?>>
                        <i class="<?php echo $icon; ?> game-icon"></i>
                        <h5><?php echo htmlspecialchars($jogo['nome']); ?></h5>
                        <?php if ($jogo['status'] == 'ativo'): ?>
                            <small class="text-success">
                                <i class="fas fa-check-circle me-1"></i>Disponível
                            </small>
                        <?php else: ?>
                            <small class="text-muted">
                                <i class="fas fa-tools me-1"></i>Em manutenção
                            </small>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
    </div>
    
    <!-- Modal para Depósito -->
    <div class="modal fade" id="modalDeposito" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-plus me-2"></i>Depositar
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>Depósito via Mercado Pago</strong><br>
                        Você será redirecionado para a página segura do Mercado Pago para concluir o pagamento.
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Valor do Depósito</label>
                        <div class="input-group">
                            <span class="input-group-text">R$</span>
                            <input type="number" class="form-control" id="valor-deposito" 
                                   placeholder="0,00" min="1.00" step="0.01" max="1000.00">
                        </div>
                        <small class="text-muted">Mínimo: R$ 1,00 | Máximo: R$ 1.000,00</small>
                    </div>
                    <div class="row mb-3">
                        <div class="col-6">
                            <button type="button" class="btn btn-outline-primary btn-sm w-100" 
                                    onclick="$('#valor-deposito').val('10.00')">R$ 10,00</button>
                        </div>
                        <div class="col-6">
                            <button type="button" class="btn btn-outline-primary btn-sm w-100" 
                                    onclick="$('#valor-deposito').val('25.00')">R$ 25,00</button>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-6">
                            <button type="button" class="btn btn-outline-primary btn-sm w-100" 
                                    onclick="$('#valor-deposito').val('50.00')">R$ 50,00</button>
                        </div>
                        <div class="col-6">
                            <button type="button" class="btn btn-outline-primary btn-sm w-100" 
                                    onclick="$('#valor-deposito').val('100.00')">R$ 100,00</button>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" onclick="processarDeposito()">
                        <i class="fas fa-credit-card me-2"></i>Pagar com Mercado Pago
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal para Saque -->
    <div class="modal fade" id="modalSaque" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-minus me-2"></i>Solicitar Saque
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>Saque via PIX</strong><br>
                        Sua solicitação será analisada e processada em até 24 horas.
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Valor do Saque</label>
                        <div class="input-group">
                            <span class="input-group-text">R$</span>
                            <input type="number" class="form-control" id="valor-saque" 
                                   placeholder="0,00" min="10.00" step="0.01" max="<?php echo $saldo; ?>">
                        </div>
                        <small class="text-muted">Mínimo: R$ 10,00 | Saldo disponível: R$ <?php echo number_format($saldo, 2, ',', '.'); ?></small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Chave PIX</label>
                        <input type="text" class="form-control" id="chave-pix" 
                               placeholder="CPF, e-mail, telefone ou chave aleatória">
                        <small class="text-muted">Informe a chave PIX para receber o saque</small>
                    </div>
                    <div class="row mb-3">
                        <div class="col-6">
                            <button type="button" class="btn btn-outline-primary btn-sm w-100" 
                                    onclick="$('#valor-saque').val('10.00')">R$ 10,00</button>
                        </div>
                        <div class="col-6">
                            <button type="button" class="btn btn-outline-primary btn-sm w-100" 
                                    onclick="$('#valor-saque').val('25.00')">R$ 25,00</button>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-6">
                            <button type="button" class="btn btn-outline-primary btn-sm w-100" 
                                    onclick="$('#valor-saque').val('50.00')">R$ 50,00</button>
                        </div>
                        <div class="col-6">
                            <button type="button" class="btn btn-outline-primary btn-sm w-100" 
                                    onclick="$('#valor-saque').val('100.00')">R$ 100,00</button>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" onclick="processarSaque()">
                        <i class="fas fa-check me-2"></i>Solicitar Saque
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal para Aposta -->
    <div class="modal fade" id="modalAposta" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-coins me-2"></i>Escolher Valor da Aposta
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="jogo-arquivo" value="">
                    <div class="mb-3">
                        <label class="form-label">Valor da Aposta</label>
                        <div class="input-group">
                            <span class="input-group-text">R$</span>
                            <input type="number" class="form-control" id="valor-aposta" 
                                   placeholder="0,00" min="0.01" step="0.01" max="<?php echo $saldo; ?>">
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-6">
                            <button type="button" class="btn btn-outline-primary btn-sm w-100" 
                                    onclick="$('#valor-aposta').val('1.00')">R$ 1,00</button>
                        </div>
                        <div class="col-6">
                            <button type="button" class="btn btn-outline-primary btn-sm w-100" 
                                    onclick="$('#valor-aposta').val('5.00')">R$ 5,00</button>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-6">
                            <button type="button" class="btn btn-outline-primary btn-sm w-100" 
                                    onclick="$('#valor-aposta').val('10.00')">R$ 10,00</button>
                        </div>
                        <div class="col-6">
                            <button type="button" class="btn btn-outline-primary btn-sm w-100" 
                                    onclick="$('#valor-aposta').val('25.00')">R$ 25,00</button>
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
                    <small class="text-muted">Saldo disponível: R$ <?php echo number_format($saldo, 2, ',', '.'); ?></small>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" onclick="iniciarJogo()">
                        <i class="fas fa-play me-2"></i>Iniciar Jogo
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        function jogar(arquivo) {
            if (arquivo && arquivo === 'velha.php') {
                // Para jogo da velha, abrir modal de aposta
                $('#modalAposta').modal('show');
                $('#jogo-arquivo').val(arquivo);
            } else if (arquivo) {
                window.location.href = arquivo;
            } else {
                alert('Jogo em manutenção!');
            }
        }
        
        function iniciarJogo() {
            const valorAposta = parseFloat($('#valor-aposta').val());
            const saldoAtual = parseFloat($('#saldo-display').text().replace('R$ ', '').replace('.', '').replace(',', '.'));
            const arquivo = $('#jogo-arquivo').val();
            
            if (!valorAposta || valorAposta <= 0) {
                alert('Digite um valor de aposta válido!');
                return;
            }
            
            if (valorAposta > saldoAtual) {
                alert('Saldo insuficiente para esta aposta!');
                return;
            }
            
            // Processar aposta e redirecionar
            $.ajax({
                url: 'ajax/processar_aposta.php',
                type: 'POST',
                data: {
                    valor_aposta: valorAposta,
                    jogo: 'velha'
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        // Atualizar saldo na tela
                        $('#saldo-display').text('R$ ' + response.novo_saldo);
                        // Redirecionar para o jogo com a aposta
                        window.location.href = arquivo + '?aposta=' + valorAposta;
                    } else {
                        alert(response.message || 'Erro ao processar aposta!');
                    }
                },
                error: function() {
                    alert('Erro ao processar aposta. Tente novamente.');
                }
            });
        }
        
        function depositar() {
            $('#modalDeposito').modal('show');
        }
        
        function sacar() {
            $('#modalSaque').modal('show');
        }
        
        // Função para processar saque
        function processarSaque() {
            const valorSaque = parseFloat($('#valor-saque').val());
            const chavePix = $('#chave-pix').val().trim();
            const saldoAtual = parseFloat($('#saldo-display').text().replace('R$ ', '').replace('.', '').replace(',', '.'));
            
            if (!valorSaque || valorSaque <= 0) {
                alert('Digite um valor de saque válido!');
                return;
            }
            
            if (valorSaque < 10.00) {
                alert('Valor mínimo de saque é R$ 10,00!');
                return;
            }
            
            if (!chavePix) {
                alert('Informe a chave PIX para receber o saque!');
                return;
            }
            
            if (valorSaque > saldoAtual) {
                alert('Saldo insuficiente para este saque!');
                return;
            }
            
            // Mostrar loading
            const btnSaque = $('#modalSaque .btn-primary');
            const textoOriginal = btnSaque.html();
            btnSaque.html('<i class="fas fa-spinner fa-spin me-2"></i>Processando...').prop('disabled', true);
            
            // Processar saque
            $.ajax({
                url: 'ajax/processar_saque.php',
                type: 'POST',
                data: {
                    valor_saque: valorSaque,
                    chave_pix: chavePix
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        // Atualizar saldo na tela
                        $('#saldo-display').text('R$ ' + response.novo_saldo);
                        // Fechar modal
                        $('#modalSaque').modal('hide');
                        // Limpar campos
                        $('#valor-saque').val('');
                        $('#chave-pix').val('');
                        // Mostrar mensagem de sucesso
                        alert(response.message);
                    } else {
                        alert(response.message || 'Erro ao processar saque!');
                    }
                },
                error: function() {
                    alert('Erro ao processar saque. Tente novamente.');
                },
                complete: function() {
                    // Restaurar botão
                    btnSaque.html(textoOriginal).prop('disabled', false);
                }
            });
        }
        
        // Função para processar depósito
        function processarDeposito() {
            const valorDeposito = parseFloat($('#valor-deposito').val());
            
            if (!valorDeposito || valorDeposito <= 0) {
                alert('Digite um valor de depósito válido!');
                return;
            }
            
            if (valorDeposito < 1.00) {
                alert('Valor mínimo de depósito é R$ 1,00!');
                return;
            }
            
            if (valorDeposito > 1000.00) {
                alert('Valor máximo de depósito é R$ 1.000,00!');
                return;
            }
            
            // Mostrar loading
            const btnDeposito = $('#modalDeposito .btn-primary');
            const textoOriginal = btnDeposito.html();
            btnDeposito.html('<i class="fas fa-spinner fa-spin me-2"></i>Processando...').prop('disabled', true);
            
            // Processar depósito
            $.ajax({
                url: 'ajax/processar_deposito.php',
                type: 'POST',
                data: {
                    valor_deposito: valorDeposito
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success && response.payment_url) {
                        // Fechar modal e redirecionar para Mercado Pago
                        $('#modalDeposito').modal('hide');
                        window.open(response.payment_url, '_blank');
                    } else {
                        alert(response.message || 'Erro ao processar depósito!');
                    }
                },
                error: function() {
                    alert('Erro ao processar depósito. Tente novamente.');
                },
                complete: function() {
                    // Restaurar botão
                    btnDeposito.html(textoOriginal).prop('disabled', false);
                }
            });
        }
        
        // Verificar status de depósito na URL
        function verificarStatusDeposito() {
            const urlParams = new URLSearchParams(window.location.search);
            const deposito = urlParams.get('deposito');
            
            if (deposito) {
                let mensagem = '';
                let tipo = 'info';
                
                switch(deposito) {
                    case 'sucesso':
                        mensagem = 'Depósito realizado com sucesso! Seu saldo foi atualizado.';
                        tipo = 'success';
                        // Atualizar saldo imediatamente
                        setTimeout(atualizarSaldo, 1000);
                        break;
                    case 'pendente':
                        mensagem = 'Seu depósito está sendo processado. O saldo será atualizado em alguns minutos.';
                        tipo = 'warning';
                        break;
                    case 'erro':
                        mensagem = 'Ocorreu um erro no pagamento. Tente novamente.';
                        tipo = 'danger';
                        break;
                }
                
                if (mensagem) {
                    // Mostrar notificação
                    const alertHtml = `
                        <div class="alert alert-${tipo} alert-dismissible fade show" role="alert">
                            <i class="fas fa-${tipo === 'success' ? 'check-circle' : tipo === 'warning' ? 'clock' : 'exclamation-triangle'} me-2"></i>
                            ${mensagem}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    `;
                    $('.main-content').prepend(alertHtml);
                    
                    // Limpar URL
                    history.replaceState({}, document.title, window.location.pathname);
                }
            }
        }
        
        // Função para atualizar saldo em tempo real (AJAX)
        function atualizarSaldo() {
            $.ajax({
                url: 'ajax/atualizar_saldo.php',
                type: 'GET',
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        $('#saldo-display').text('R$ ' + response.saldo);
                    }
                },
                error: function() {
                    console.log('Erro ao atualizar saldo');
                }
            });
        }
        
        // Atualizar saldo a cada 30 segundos
        setInterval(atualizarSaldo, 30000);
        
        // Verificar status de depósito ao carregar a página
        $(document).ready(function() {
            verificarStatusDeposito();
        });
    </script>
    
    <!-- Rodapé -->
    <footer style="background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(10px); border-top: 1px solid rgba(255, 255, 255, 0.2); padding: 20px 0; margin-top: 40px; text-align: center;">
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