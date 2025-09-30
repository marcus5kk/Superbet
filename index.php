<?php
require_once 'config.php';

$mensagem = '';
$tipo_mensagem = '';

// Processar formulário de login
if (isset($_POST['acao']) && $_POST['acao'] == 'login' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = limparInput($_POST['username']);
    $password = $_POST['password'];
    
    if (!empty($username) && !empty($password)) {
        $conn = conectarDB();
        $stmt = $conn->prepare("SELECT id, username, password FROM usuarios WHERE username = ? AND status = 'ativo'");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($user = $result->fetch_assoc()) {
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                
                // Atualizar último login
                $update_stmt = $conn->prepare("UPDATE usuarios SET last_login = NOW() WHERE id = ?");
                $update_stmt->bind_param("i", $user['id']);
                $update_stmt->execute();
                
                header('Location: lobby.php');
                exit();
            } else {
                $mensagem = 'Credenciais inválidas!';
                $tipo_mensagem = 'erro';
            }
        } else {
            $mensagem = 'Usuário não encontrado!';
            $tipo_mensagem = 'erro';
        }
        
        $stmt->close();
        $conn->close();
    } else {
        $mensagem = 'Preencha todos os campos!';
        $tipo_mensagem = 'erro';
    }
}

// Processar formulário de cadastro
if (isset($_POST['acao']) && $_POST['acao'] == 'cadastro' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = limparInput($_POST['username']);
    $email = limparInput($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (!empty($username) && !empty($email) && !empty($password) && !empty($confirm_password)) {
        if ($password === $confirm_password) {
            if (strlen($password) >= 6) {
                $conn = conectarDB();
                
                // Verificar se usuário já existe
                $check_stmt = $conn->prepare("SELECT id FROM usuarios WHERE username = ? OR email = ?");
                $check_stmt->bind_param("ss", $username, $email);
                $check_stmt->execute();
                $check_result = $check_stmt->get_result();
                
                if ($check_result->num_rows == 0) {
                    $password_hash = password_hash($password, PASSWORD_DEFAULT);
                    $insert_stmt = $conn->prepare("INSERT INTO usuarios (username, email, password, saldo) VALUES (?, ?, ?, 0.00)");
                    $insert_stmt->bind_param("sss", $username, $email, $password_hash);
                    
                    if ($insert_stmt->execute()) {
                        $mensagem = 'Cadastro realizado com sucesso! Faça login para continuar.';
                        $tipo_mensagem = 'sucesso';
                    } else {
                        $mensagem = 'Erro ao criar conta. Tente novamente.';
                        $tipo_mensagem = 'erro';
                    }
                    
                    $insert_stmt->close();
                } else {
                    $mensagem = 'Usuário ou email já existem!';
                    $tipo_mensagem = 'erro';
                }
                
                $check_stmt->close();
                $conn->close();
            } else {
                $mensagem = 'A senha deve ter pelo menos 6 caracteres!';
                $tipo_mensagem = 'erro';
            }
        } else {
            $mensagem = 'As senhas não coincidem!';
            $tipo_mensagem = 'erro';
        }
    } else {
        $mensagem = 'Preencha todos os campos!';
        $tipo_mensagem = 'erro';
    }
}

// Redirecionar se já estiver logado
if (isset($_SESSION['user_id'])) {
    header('Location: lobby.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?> - Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: url('img/index.jpg') no-repeat center center fixed;
            background-size: cover;
            background-color: #f0f0f0;
            min-height: 100vh;
            font-family: 'Arial', sans-serif;
            position: relative;
        }
        
        .login-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            backdrop-filter: blur(10px);
        }
        
        .nav-pills .nav-link {
            border-radius: 25px;
            margin: 0 5px;
            color: #0f4c3a;
        }
        
        .nav-pills .nav-link.active {
            background: linear-gradient(45deg, #0f4c3a, #083d30);
            color: white !important;
        }
        
        .btn-primary {
            background: linear-gradient(45deg, #0f4c3a, #083d30);
            border: none;
            border-radius: 25px;
            padding: 12px 30px;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }
        
        .form-control {
            border-radius: 10px;
            border: 1px solid #ddd;
            padding: 12px 15px;
        }
        
        .form-control:focus {
            border-color: #0f4c3a;
            box-shadow: 0 0 0 0.2rem rgba(15, 76, 58, 0.25);
        }
        
        .alert {
            border-radius: 10px;
            border: none;
        }
        
        @media (max-width: 768px) {
            .login-card {
                margin: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center align-items-center min-vh-100">
            <div class="col-md-6 col-lg-5">
                <div class="login-card p-4">
                    <div class="text-center mb-4">
                        <i class="fas fa-gamepad fa-3x mb-3" style="color: #0f4c3a;"></i>
                        <h2 class="fw-bold"><?php echo SITE_NAME; ?></h2>
                        <p class="text-muted">Sua plataforma de jogos online</p>
                    </div>
                    
                    <?php if (!empty($mensagem)): ?>
                        <div class="alert alert-<?php echo $tipo_mensagem == 'erro' ? 'danger' : 'success'; ?> alert-dismissible fade show">
                            <i class="fas fa-<?php echo $tipo_mensagem == 'erro' ? 'exclamation-triangle' : 'check-circle'; ?> me-2"></i>
                            <?php echo $mensagem; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Navegação Login/Cadastro -->
                    <ul class="nav nav-pills nav-justified mb-4" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active" data-bs-toggle="pill" href="#login">
                                <i class="fas fa-sign-in-alt me-2"></i>Login
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" data-bs-toggle="pill" href="#cadastro">
                                <i class="fas fa-user-plus me-2"></i>Cadastro
                            </a>
                        </li>
                    </ul>
                    
                    <div class="tab-content">
                        <!-- Formulário de Login -->
                        <div class="tab-pane fade show active" id="login">
                            <form method="POST" action="">
                                <input type="hidden" name="acao" value="login">
                                
                                <div class="mb-3">
                                    <label class="form-label">
                                        <i class="fas fa-user me-2"></i>Usuário
                                    </label>
                                    <input type="text" class="form-control" name="username" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">
                                        <i class="fas fa-lock me-2"></i>Senha
                                    </label>
                                    <input type="password" class="form-control" name="password" required>
                                </div>
                                
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="fas fa-sign-in-alt me-2"></i>Entrar
                                </button>
                            </form>
                        </div>
                        
                        <!-- Formulário de Cadastro -->
                        <div class="tab-pane fade" id="cadastro">
                            <form method="POST" action="">
                                <input type="hidden" name="acao" value="cadastro">
                                
                                <div class="mb-3">
                                    <label class="form-label">
                                        <i class="fas fa-user me-2"></i>Usuário
                                    </label>
                                    <input type="text" class="form-control" name="username" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">
                                        <i class="fas fa-envelope me-2"></i>Email
                                    </label>
                                    <input type="email" class="form-control" name="email" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">
                                        <i class="fas fa-lock me-2"></i>Senha
                                    </label>
                                    <input type="password" class="form-control" name="password" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">
                                        <i class="fas fa-lock me-2"></i>Confirmar Senha
                                    </label>
                                    <input type="password" class="form-control" name="confirm_password" required>
                                </div>
                                
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="fas fa-user-plus me-2"></i>Cadastrar
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Rodapé -->
    <footer style="background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(10px); border-top: 1px solid rgba(255, 255, 255, 0.2); padding: 20px 0; margin-top: 40px; text-align: center; position: fixed; bottom: 0; width: 100%;">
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
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>