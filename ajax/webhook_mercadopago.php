<?php
require_once '../config.php';

// Log de debug (remover em produção)
error_log("Webhook Mercado Pago chamado: " . file_get_contents('php://input'));

$access_token = getenv('MERCADOPAGO_ACCESS_TOKEN') ?: 'APP_USR-4660471448018241-092619-f3615b2586e157d703dbd998d0ee5cb3-285950679';

// Verificar se é notificação do Mercado Pago
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $json = file_get_contents('php://input');
    $data = json_decode($json, true);
    
    if (isset($data['type']) && $data['type'] == 'payment') {
        $payment_id = $data['data']['id'];
        
        // Consultar informações do pagamento
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://api.mercadopago.com/v1/payments/{$payment_id}");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $access_token
        ]);
        
        $response = curl_exec($ch);
        curl_close($ch);
        
        $payment = json_decode($response, true);
        
        if ($payment && isset($payment['status'])) {
            // Extrair user_id da external_reference
            if (isset($payment['external_reference'])) {
                $external_ref = $payment['external_reference'];
                $parts = explode('_', $external_ref);
                
                if (count($parts) >= 3 && $parts[0] == 'deposito') {
                    $user_id = (int)$parts[1];
                    $valor = (float)$payment['transaction_amount'];
                    
                    $conn = conectarDB();
                    
                    if ($payment['status'] == 'approved') {
                        // Pagamento aprovado - adicionar saldo
                        $stmt = $conn->prepare("SELECT saldo FROM usuarios WHERE id = ?");
                        $stmt->bind_param("i", $user_id);
                        $stmt->execute();
                        $result = $stmt->get_result();
                        $user = $result->fetch_assoc();
                        
                        if ($user) {
                            $saldo_anterior = $user['saldo'];
                            $novo_saldo = $saldo_anterior + $valor;
                            
                            // Atualizar saldo
                            $update_stmt = $conn->prepare("UPDATE usuarios SET saldo = ? WHERE id = ?");
                            $update_stmt->bind_param("di", $novo_saldo, $user_id);
                            $update_stmt->execute();
                            
                            // Registrar transação
                            $trans_stmt = $conn->prepare("INSERT INTO transacoes (user_id, tipo, valor, saldo_anterior, saldo_atual, descricao) VALUES (?, ?, ?, ?, ?, ?)");
                            $descricao = "Depósito aprovado via Mercado Pago - ID: {$payment_id}";
                            $tipo = 'deposito';
                            
                            $trans_stmt->bind_param("isddds", $user_id, $tipo, $valor, $saldo_anterior, $novo_saldo, $descricao);
                            $trans_stmt->execute();
                            
                            error_log("Depósito aprovado para usuário {$user_id}: R$ {$valor}");
                            
                            $trans_stmt->close();
                            $update_stmt->close();
                        }
                        $stmt->close();
                    } elseif ($payment['status'] == 'rejected' || $payment['status'] == 'cancelled') {
                        // Pagamento rejeitado/cancelado - registrar
                        $stmt = $conn->prepare("INSERT INTO transacoes (user_id, tipo, valor, saldo_anterior, saldo_atual, descricao) VALUES (?, ?, ?, ?, ?, ?)");
                        $saldo_atual = obterSaldoUsuario($user_id);
                        $descricao = "Depósito {$payment['status']} via Mercado Pago - ID: {$payment_id}";
                        $tipo = 'deposito_' . $payment['status'];
                        
                        $stmt->bind_param("isddds", $user_id, $tipo, $valor, $saldo_atual, $saldo_atual, $descricao);
                        $stmt->execute();
                        $stmt->close();
                    }
                    
                    $conn->close();
                }
            }
        }
    }
}

http_response_code(200);
echo "OK";
?>