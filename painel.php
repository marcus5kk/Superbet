<?php
require_once 'config.php';
verificarLogin();

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];

// Verificar se é admin
$conn = conectarDB();
$stmt = $conn->prepare("SELECT nivel FROM usuarios WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user || $user['nivel'] != 1) {
    header('Location: lobby.php');
    exit();
}

// Processar logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: index.php');
    exit();
}

$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?> - Painel Administrativo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: #f0f0f0;
            min-height: 100vh;
            font-family: 'Arial', sans-serif;
        }
        
        .navbar {
            background: linear-gradient(45deg, #0f4c3a, #083d30) !important;
        }
        
        .main-content {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            margin: 20px 0;
            padding: 30px;
        }
        
        .nav-pills .nav-link {
            color: #0f4c3a;
            border-radius: 10px;
        }
        
        .nav-pills .nav-link.active {
            background: linear-gradient(45deg, #0f4c3a, #083d30);
        }
        
        .table-responsive {
            border-radius: 10px;
            overflow: hidden;
        }
        
        .badge-pendente {
            background: #ffc107;
        }
        
        .badge-concluida {
            background: #28a745;
        }
        
        .badge-cancelada {
            background: #dc3545;
        }
        
        .btn-action {
            padding: 5px 15px;
            font-size: 0.875rem;
        }
        
        @media (max-width: 768px) {
            .main-content {
                margin: 10px;
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand fw-bold" href="lobby.php">
                <i class="fas fa-gamepad me-2"></i><?php echo SITE_NAME; ?>
            </a>
            
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3 text-white">
                    <i class="fas fa-user-shield me-1"></i>Admin: <strong><?php echo htmlspecialchars($username); ?></strong>
                </span>
                <a href="lobby.php" class="btn btn-outline-light btn-sm me-2">
                    <i class="fas fa-arrow-left me-1"></i>Voltar
                </a>
                <a href="?logout=1" class="btn btn-outline-light btn-sm">
                    <i class="fas fa-sign-out-alt me-1"></i>Sair
                </a>
            </div>
        </div>
    </nav>
    
    <div class="container">
        <div class="main-content">
            <h2 class="mb-4">
                <i class="fas fa-cog me-2"></i>Painel Administrativo
            </h2>
            
            <!-- Navegação por abas -->
            <ul class="nav nav-pills mb-4" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active" data-bs-toggle="pill" href="#solicitacoes">
                        <i class="fas fa-money-bill-wave me-2"></i>Solicitações de Saque
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" data-bs-toggle="pill" href="#usuarios">
                        <i class="fas fa-users me-2"></i>Usuários
                    </a>
                </li>
            </ul>
            
            <div class="tab-content">
                <!-- Aba: Solicitações de Saque -->
                <div class="tab-pane fade show active" id="solicitacoes">
                    <h4 class="mb-3">Solicitações de Saque</h4>
                    <div class="table-responsive">
                        <table class="table table-striped" id="tabelaSolicitacoes">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Usuário</th>
                                    <th>Valor</th>
                                    <th>Chave PIX</th>
                                    <th>Status</th>
                                    <th>Data</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody id="listaSolicitacoes">
                                <tr>
                                    <td colspan="7" class="text-center">
                                        <i class="fas fa-spinner fa-spin me-2"></i>Carregando...
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- Aba: Usuários -->
                <div class="tab-pane fade" id="usuarios">
                    <h4 class="mb-3">Gerenciar Usuários</h4>
                    <div class="table-responsive">
                        <table class="table table-striped" id="tabelaUsuarios">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Usuário</th>
                                    <th>Email</th>
                                    <th>Saldo</th>
                                    <th>Nível</th>
                                    <th>Status</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody id="listaUsuarios">
                                <tr>
                                    <td colspan="7" class="text-center">
                                        <i class="fas fa-spinner fa-spin me-2"></i>Carregando...
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal Editar Saldo -->
    <div class="modal fade" id="modalEditarSaldo" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-edit me-2"></i>Editar Saldo
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="edit-user-id">
                    <div class="mb-3">
                        <label class="form-label">Usuário</label>
                        <input type="text" class="form-control" id="edit-username" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Novo Saldo</label>
                        <div class="input-group">
                            <span class="input-group-text">R$</span>
                            <input type="number" class="form-control" id="edit-novo-saldo" 
                                   placeholder="0,00" min="0" step="0.01">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" onclick="salvarSaldo()">
                        <i class="fas fa-save me-2"></i>Salvar
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        // Carregar solicitações de saque
        function carregarSolicitacoes() {
            $.ajax({
                url: 'ajax/listar_solicitacoes.php',
                type: 'GET',
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        let html = '';
                        
                        if (response.solicitacoes.length === 0) {
                            html = '<tr><td colspan="7" class="text-center">Nenhuma solicitação encontrada</td></tr>';
                        } else {
                            response.solicitacoes.forEach(function(s) {
                                const statusClass = 'badge-' + s.status;
                                const statusText = s.status.charAt(0).toUpperCase() + s.status.slice(1);
                                const data = new Date(s.created_at).toLocaleString('pt-BR');
                                
                                let acoes = '';
                                if (s.status === 'pendente') {
                                    acoes = `
                                        <button class="btn btn-success btn-sm btn-action me-1" onclick="atualizarStatus(${s.id}, 'concluida')">
                                            <i class="fas fa-check"></i> Aprovar
                                        </button>
                                        <button class="btn btn-danger btn-sm btn-action" onclick="atualizarStatus(${s.id}, 'cancelada')">
                                            <i class="fas fa-times"></i> Cancelar
                                        </button>
                                    `;
                                } else {
                                    acoes = '<small class="text-muted">Processado</small>';
                                }
                                
                                html += `
                                    <tr>
                                        <td>${s.id}</td>
                                        <td>${s.username}</td>
                                        <td>R$ ${parseFloat(s.valor).toFixed(2).replace('.', ',')}</td>
                                        <td><small>${s.chave_pix}</small></td>
                                        <td><span class="badge ${statusClass}">${statusText}</span></td>
                                        <td><small>${data}</small></td>
                                        <td>${acoes}</td>
                                    </tr>
                                `;
                            });
                        }
                        
                        $('#listaSolicitacoes').html(html);
                    }
                },
                error: function() {
                    $('#listaSolicitacoes').html('<tr><td colspan="7" class="text-center text-danger">Erro ao carregar solicitações</td></tr>');
                }
            });
        }
        
        // Atualizar status de saque
        function atualizarStatus(saqueId, status) {
            const statusText = status === 'concluida' ? 'aprovar' : 'cancelar';
            
            if (!confirm(`Deseja realmente ${statusText} esta solicitação?`)) {
                return;
            }
            
            $.ajax({
                url: 'ajax/atualizar_status_saque.php',
                type: 'POST',
                data: {
                    saque_id: saqueId,
                    status: status
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        alert(response.message);
                        carregarSolicitacoes();
                    } else {
                        alert(response.message);
                    }
                },
                error: function() {
                    alert('Erro ao atualizar status');
                }
            });
        }
        
        // Carregar usuários
        function carregarUsuarios() {
            $.ajax({
                url: 'ajax/listar_usuarios.php',
                type: 'GET',
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        let html = '';
                        
                        response.usuarios.forEach(function(u) {
                            const nivel = u.nivel == 1 ? '<span class="badge bg-danger">Admin</span>' : '<span class="badge bg-primary">Usuário</span>';
                            const status = u.status === 'ativo' ? '<span class="badge bg-success">Ativo</span>' : '<span class="badge bg-secondary">Inativo</span>';
                            
                            html += `
                                <tr>
                                    <td>${u.id}</td>
                                    <td>${u.username}</td>
                                    <td>${u.email}</td>
                                    <td>R$ ${parseFloat(u.saldo).toFixed(2).replace('.', ',')}</td>
                                    <td>${nivel}</td>
                                    <td>${status}</td>
                                    <td>
                                        <button class="btn btn-primary btn-sm btn-action" onclick="editarSaldo(${u.id}, '${u.username}', ${u.saldo})">
                                            <i class="fas fa-edit"></i> Saldo
                                        </button>
                                    </td>
                                </tr>
                            `;
                        });
                        
                        $('#listaUsuarios').html(html);
                    }
                },
                error: function() {
                    $('#listaUsuarios').html('<tr><td colspan="7" class="text-center text-danger">Erro ao carregar usuários</td></tr>');
                }
            });
        }
        
        // Editar saldo do usuário
        function editarSaldo(userId, username, saldoAtual) {
            $('#edit-user-id').val(userId);
            $('#edit-username').val(username);
            $('#edit-novo-saldo').val(parseFloat(saldoAtual).toFixed(2));
            $('#modalEditarSaldo').modal('show');
        }
        
        // Salvar novo saldo
        function salvarSaldo() {
            const userId = $('#edit-user-id').val();
            const novoSaldo = parseFloat($('#edit-novo-saldo').val());
            
            if (isNaN(novoSaldo) || novoSaldo < 0) {
                alert('Informe um saldo válido!');
                return;
            }
            
            $.ajax({
                url: 'ajax/editar_saldo_usuario.php',
                type: 'POST',
                data: {
                    user_id: userId,
                    novo_saldo: novoSaldo
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        alert(response.message);
                        $('#modalEditarSaldo').modal('hide');
                        carregarUsuarios();
                    } else {
                        alert(response.message);
                    }
                },
                error: function() {
                    alert('Erro ao atualizar saldo');
                }
            });
        }
        
        // Carregar dados ao iniciar
        $(document).ready(function() {
            carregarSolicitacoes();
            carregarUsuarios();
            
            // Atualizar a cada 30 segundos
            setInterval(carregarSolicitacoes, 30000);
            setInterval(carregarUsuarios, 30000);
        });
    </script>
</body>
</html>
